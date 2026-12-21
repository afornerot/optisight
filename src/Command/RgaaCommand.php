<?php

namespace App\Command;

use App\Entity\Analysis;
use App\Entity\PageReport;
use App\Service\LighthouseService;
use App\Service\Pa11yService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:rgaa', description: 'Run RGAA/Lighthouse analysis on crawled pages')]
class RgaaCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private LighthouseService $lighthouse,
        private Pa11yService $pa11y,
        private LoggerInterface $logger,
        private ManagerRegistry $doctrine,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('analysis_id', InputArgument::REQUIRED, 'Analysis ID to run RGAA on');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = (int) $input->getArgument('analysis_id');
        $analysis = $this->em->getRepository(Analysis::class)->find($id);

        if (!$analysis) {
            $output->writeln("ERROR:Analyse #{$id} introuvable.");
            return Command::FAILURE;
        }

        if ($analysis->getStatus() === Analysis::STATUS_RUNNING) {
            $output->writeln("INFO:Analyse déjà en cours.");
            return Command::SUCCESS;
        }

        $site = $analysis->getSite();
        $crawlMetadata = $site->getCrawlMetadata();

        if (empty($crawlMetadata)) {
            $output->writeln("ERROR:Aucune donnée de crawl pour \"{$site->getName()}\". Veuillez d'abord crawler le site.");
            return Command::FAILURE;
        }

        // Un relancement repart de zero : sans cette purge, chaque run
        // ajoute ses rapports et la page de resultats affiche les memes
        // pages en double (171 lignes pour 69 URL apres trois lancements).
        $this->em->createQuery('DELETE FROM App\Entity\PageReport p WHERE p.analysis = :analysis')
            ->setParameter('analysis', $analysis)
            ->execute();

        $analysis->setStatus(Analysis::STATUS_RUNNING);
        $analysis->setStartedAt(new \DateTimeImmutable());
        $analysis->setTotalPages(count($crawlMetadata));
        $this->em->flush();

        $output->writeln("TITLE:Analyse RGAA + Lighthouse");
        $output->writeln("SITE:{$site->getName()}");
        $output->writeln("PAGES:" . count($crawlMetadata));
        $output->writeln("STEP:Analyse en cours...");

        $cookieHeader = $site->getCookieHeader();

        try {
            $total = count($crawlMetadata);

            foreach ($crawlMetadata as $i => $page) {
                $num = $i + 1;

                $this->em->refresh($analysis);
                if ($analysis->getStatus() === Analysis::STATUS_CANCELLED) {
                    $output->writeln("INFO:Analyse annulée par l'utilisateur.");
                    return Command::SUCCESS;
                }

                $output->writeln("PAGE_START:{$num}:{$total}:{$page['url']}");
                $this->logger->info('RGAA page started', ['num' => $num, 'total' => $total, 'url' => $page['url']]);

                $report = new PageReport();
                $report->setAnalysis($analysis);
                $report->setUrl($page['url']);
                $report->setHttpStatus($page['status'] ?? null);
                $report->setSeoTitle($page['title'] ?? null);
                $report->setSeoDescription($page['metaDescription'] ?? null);
                $report->setSeoH1Count($page['h1Count'] ?? null);
                $report->setSeoCanonical($page['canonical'] ?? null);
                $report->setCrawlMetadata([
                    'depth' => $page['depth'] ?? null,
                ]);

                // Les deux moteurs tournent en parallele : chacun lance son
                // Chromium. Les demarrer tous les deux avant d'en attendre un
                // divise le temps par page (14 s -> ~7 s) sans changer le
                // resultat.
                $lhProcess = $this->lighthouse->start($page['url'], $cookieHeader, $site->getRootUrl());
                $paProcess = $this->pa11y->start($page['url'], $cookieHeader);
                $lhResult = $this->lighthouse->parse($lhProcess, $page['url']);
                $paResult = $this->pa11y->parse($paProcess, $page['url']);

                if ($lhResult) {
                    $report->setLhPerformance($lhResult['performance']);
                    $report->setLhAccessibility($lhResult['accessibility']);
                    $report->setLhSeo($lhResult['seo']);
                    $report->setLhBestPractices($lhResult['bestPractices']);
                    $report->setLighthouseReport($lhResult['raw']);
                    $output->writeln("LH:{$lhResult['performance']}:{$lhResult['accessibility']}:{$lhResult['seo']}");
                } else {
                    $output->writeln("LH:NONE");
                }

                if ($paResult) {
                    $errors = count($paResult['errors']);
                    $warnings = count($paResult['warnings']);
                    $report->setRgaaScore($paResult['score']);
                    $report->setRgaaErrors($paResult['errors']);
                    $report->setRgaaWarnings($paResult['warnings']);
                    $report->setPa11yReport($paResult['raw']);
                    $output->writeln("RGAA:{$paResult['score']}:{$errors}:{$warnings}");
                } else {
                    $output->writeln("RGAA:NONE");
                }

                $this->em->persist($report);
                $this->em->flush();

                $this->logger->info('RGAA page completed', [
                    'num' => $num,
                    'url' => $page['url'],
                    'lh_result' => $lhResult !== null,
                    'pa11y_result' => $paResult !== null,
                ]);

                $analysis->setPagesCrawled($num);
                $this->em->flush();

                // Chaque rapport Lighthouse pèse des centaines de kilo-octets et
                // reste attaché au gestionnaire d'entités : sans purge périodique,
                // un site de quelques centaines de pages épuise la mémoire de PHP.
                if ($num % 20 === 0) {
                    $this->em->clear();
                    $analysis = $this->em->getRepository(Analysis::class)->find($id);
                    if ($analysis === null) {
                        throw new \RuntimeException("Analyse #{$id} introuvable pendant le traitement.");
                    }
                }
            }

            $this->em->refresh($analysis);
            if ($analysis->getStatus() !== Analysis::STATUS_CANCELLED) {
                $analysis->setStatus(Analysis::STATUS_COMPLETED);
                $analysis->setCompletedAt(new \DateTimeImmutable());
                $this->em->flush();
            }

            $output->writeln("DONE:{$total} page(s) analysée(s).");
            $this->logger->info('RGAA analysis completed', ['total' => $total]);
        } catch (\Throwable $e) {
            $this->logger->error('RGAA analysis failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            // Un echec de flush ferme l'EntityManager : sans reset, le find()
            // ci-dessous jette EntityManagerClosed et l'analyse reste bloquee
            // en statut "running" pour toujours.
            if (!$this->em->isOpen()) {
                $this->doctrine->resetManager();
                $manager = $this->doctrine->getManager();
                if ($manager instanceof EntityManagerInterface) {
                    $this->em = $manager;
                }
            } else {
                $this->em->clear();
            }
            $analysis = $this->em->getRepository(Analysis::class)->find($id);
            if ($analysis) {
                $analysis->setStatus(Analysis::STATUS_FAILED);
                $analysis->setErrorMessage($e->getMessage());
                $this->em->flush();
            }
            $output->writeln("ERROR:Échec de l'analyse : {$e->getMessage()}");
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
