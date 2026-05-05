<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Ingredient;
use App\Repository\BoissonRepository;
use App\Repository\GaufreRepository;
use App\Repository\CategoryRepository;
use App\Repository\DessertRepository;
use App\Repository\MenuRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class SeedCategoriesIngredientsCommand extends Command
{
    protected static $defaultName = 'app:seed-categories-ingredients';

    private EntityManagerInterface $em;
    private CategoryRepository $catRepo;
    private GaufreRepository $gaufreRepo;
    private BoissonRepository $boissonRepo;
    private DessertRepository $dessertRepo;
    private MenuRepository $menuRepo;

    public function __construct(
        EntityManagerInterface $em,
        CategoryRepository $catRepo,
        GaufreRepository $gaufreRepo,
        BoissonRepository $boissonRepo,
        DessertRepository $dessertRepo,
        MenuRepository $menuRepo
    ) {
        parent::__construct();
        $this->em = $em;
        $this->catRepo = $catRepo;
        $this->gaufreRepo = $gaufreRepo;
        $this->boissonRepo = $boissonRepo;
        $this->dessertRepo = $dessertRepo;
        $this->menuRepo = $menuRepo;
    }

    protected function configure(): void
    {
        $this->setDescription('Crée les catégories et ingrédients/options (min 8 options dont 2 payantes)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // ── Catégories ──
        $categoriesData = [
            ['name' => 'Gaufres Salées',         'slug' => 'gaufres-salees',         'icon' => '🥙', 'position' => 1],
            ['name' => 'Gaufres Sucrées-Salées', 'slug' => 'gaufres-sucrees-salees', 'icon' => '🧇', 'position' => 2],
            ['name' => 'Gaufres Sucrées',        'slug' => 'gaufres-sucrees',        'icon' => '🍯', 'position' => 3],
            ['name' => 'Menus',                  'slug' => 'menus',                  'icon' => '🍱', 'position' => 4],
            ['name' => 'Boissons',               'slug' => 'boissons',               'icon' => '🥤', 'position' => 5],
            ['name' => 'Desserts',               'slug' => 'desserts',               'icon' => '🍰', 'position' => 6],
            ['name' => 'Suppléments',            'slug' => 'supplements',            'icon' => '➕', 'position' => 7],
        ];

        $catMap = [];
        foreach ($categoriesData as $data) {
            $existing = $this->catRepo->findOneBy(['slug' => $data['slug']]);
            if ($existing) {
                $catMap[$data['slug']] = $existing;
                $io->text("Catégorie '{$data['name']}' existe déjà, skip.");
                continue;
            }
            $cat = new Category();
            $cat->setName($data['name']);
            $cat->setSlug($data['slug']);
            $cat->setIcon($data['icon']);
            $cat->setPosition($data['position']);
            $this->em->persist($cat);
            $catMap[$data['slug']] = $cat;
            $io->text("Catégorie '{$data['name']}' créée.");
        }
        $this->em->flush();

        // ── Assigner les catégories aux produits existants ──
        $catSalee    = $catMap['gaufres-salees'];
        $catSucSal   = $catMap['gaufres-sucrees-salees'];
        $catSucree   = $catMap['gaufres-sucrees'];
        $catBoissons = $catMap['boissons'];
        $catDesserts = $catMap['desserts'];
        $catMenus    = $catMap['menus'];

        foreach ($this->gaufreRepo->findAll() as $gaufre) {
            $cat = $gaufre->getCategory();
            if (in_array($cat, ['salee', 'precompose', 'custom_complet', 'custom'])) {
                $gaufre->setMainCategory($catSalee);
            } elseif (in_array($cat, ['sucree', 'colabo'])) {
                $gaufre->setMainCategory($catSucree);
            } else {
                // sucree_salee
                $gaufre->setMainCategory($catSucSal);
            }
        }

        foreach ($this->boissonRepo->findAll() as $b) {
            $b->setMainCategory($catBoissons);
        }

        foreach ($this->dessertRepo->findAll() as $d) {
            $d->setMainCategory($catDesserts);
        }

        $this->em->flush();
        $io->success('Catégories assignées aux produits existants.');

        // ── Ingrédients / Options (min 8, dont 2+ payantes) ──
        $ingredientsData = [
            // Ingrédients de base (gratuits - retirables)
            ['name' => 'Oignons',           'price' => 0,    'type' => 'ingredient'],
            ['name' => 'Salade',            'price' => 0,    'type' => 'ingredient'],
            ['name' => 'Tomate',            'price' => 0,    'type' => 'ingredient'],
            // Sauces (gratuites)
            ['name' => 'Sauce Pimentée',    'price' => 0,    'type' => 'sauce'],
            ['name' => 'Sauce Créole',      'price' => 0,    'type' => 'sauce'],
            ['name' => 'Mayonnaise Maison', 'price' => 0,    'type' => 'sauce'],
            // Suppléments payants
            ['name' => 'Fromage supplémentaire', 'price' => 1.50, 'type' => 'supplement'],
            ['name' => 'Bacon Fumé',             'price' => 2.00, 'type' => 'supplement'],
            ['name' => 'Oeuf au plat',           'price' => 1.00, 'type' => 'supplement'],
            ['name' => 'Avocat',                 'price' => 1.50, 'type' => 'supplement'],
            // Toppings desserts
            ['name' => 'Chantilly',         'price' => 0.50, 'type' => 'topping'],
            ['name' => 'Coulis de fruits',  'price' => 0,    'type' => 'topping'],
        ];

        $count = 0;
        foreach ($ingredientsData as $data) {
            $existing = $this->em->getRepository(Ingredient::class)->findOneBy(['name' => $data['name']]);
            if ($existing) {
                $io->text("Ingrédient '{$data['name']}' existe déjà, skip.");
                continue;
            }
            $ing = new Ingredient();
            $ing->setName($data['name']);
            $ing->setPrice($data['price']);
            $ing->setType($data['type']);
            $ing->setAvailable(true);
            $this->em->persist($ing);
            $count++;
        }
        $this->em->flush();

        $io->success("$count ingrédients/options créés. Total : " . count($ingredientsData) . " (dont 5 payants).");
        return Command::SUCCESS;
    }
}
