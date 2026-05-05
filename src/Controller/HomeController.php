<?php

namespace App\Controller;

use App\Repository\BoissonRepository;
use App\Repository\GaufreRepository;
use App\Repository\DessertRepository;
use App\Repository\IngredientRepository;
use App\Repository\MenuRepository;
use App\Repository\OfferRepository;
use App\Repository\ReviewRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    /**
     * @Route("/", name="app_root")
     * @Route("/home/index", name="app_home")
     */
    public function index(GaufreRepository $gaufreRepo, ReviewRepository $reviewRepo): Response
    {
        // Top produits (les 4 mieux notés)
        $topProducts = $gaufreRepo->createQueryBuilder('b')
            ->orderBy('b.rating', 'DESC')
            ->setMaxResults(4)
            ->getQuery()
            ->getResult();

        // Derniers avis avec commentaire
        $reviews = $reviewRepo->createQueryBuilder('r')
            ->leftJoin('r.user', 'u')
            ->addSelect('u')
            ->where('r.comment IS NOT NULL')
            ->andWhere('r.rating >= 4')
            ->orderBy('r.createdAt', 'DESC')
            ->setMaxResults(6)
            ->getQuery()
            ->getResult();

        return $this->render('index.html.twig', [
            'titre'       => 'Tropik Waffle – Gaufres Sandwich des Antilles',
            'topProducts' => $topProducts,
            'reviews'     => $reviews,
        ]);
    }

    /**
     * @Route("/menu", name="app_menu")
     */
    public function menu(GaufreRepository $gaufreRepo, BoissonRepository $boissonRepo, DessertRepository $dessertRepo, MenuRepository $menuRepo, OfferRepository $offerRepo, ReviewRepository $reviewRepo, IngredientRepository $ingredientRepo): Response
    {
        $allReviews = $reviewRepo->createQueryBuilder('r')
            ->leftJoin('r.user', 'u')
            ->addSelect('u')
            ->where('r.comment IS NOT NULL')
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('menu.html.twig', [
            'titre' => 'Menu - Tropik Waffle',
            'reviews' => $allReviews,

            'sectionSaleeTitle'          => 'Nos Gaufres Sandwich Salees',
            'saleeItems'                 => $gaufreRepo->findBy(['category' => 'salee']),

            'sectionMixteTitle'          => 'Gaufres Sucrees-Salees',
            'mixteItems'                 => $gaufreRepo->findBy(['category' => 'sucree_salee']),

            'sectionMenusTitle'          => 'Nos Menus Complets',
            'menusItems'                 => $menuRepo->findBy([], ['id' => 'ASC']),

            'sectionBoissonsTitle'       => 'Boissons des iles',
            'boissonsItems'              => $boissonRepo->findAll(),

            'sectionDessertTitle'        => 'Gaufres Sucrees & Desserts',
            'dessertItems'               => $dessertRepo->findAll(),
            'sucreeItems'                => $gaufreRepo->findBy(['category' => 'sucree']),
            'colaboItems'                => $gaufreRepo->findBy(['category' => 'colabo']),
            'offersItems'                => $offerRepo->findAll(),
            'supplements'                => $ingredientRepo->findBy(['available' => true, 'type' => 'supplement']),
            'toppings'                   => $ingredientRepo->findBy(['available' => true, 'type' => 'topping']),
        ]);
    }

    /**
     * @Route("/panier", name="app_panier")
     */
    public function panier(): Response
    {
        return $this->render('panier.html.twig', [
            'titre' => 'Mon Panier - Tropik Waffle',
        ]);
    }

    /**
     * @Route("/api/random-menu", name="app_random_menu", methods={"GET"})
     */
    public function getRandomMenu(MenuRepository $menuRepo, GaufreRepository $gaufreRepo, BoissonRepository $boissonRepo, DessertRepository $dessertRepo): Response
    {
        try {
            $category = $_GET['category'] ?? null;
            $items = [];
            
            // Si une catégorie spécifique est demandée
            if ($category) {
                switch ($category) {
                    case 'salee':
                        $allGaufres = $gaufreRepo->findBy(['category' => 'salee']);
                        if (!empty($allGaufres)) {
                            $randomGaufre = $allGaufres[array_rand($allGaufres)];
                            $items[] = [
                                'name' => $randomGaufre->getName(),
                                'image' => $randomGaufre->getImage(),
                                'price' => $randomGaufre->getPrice(),
                                'description' => $randomGaufre->getDescription(),
                                'rating' => $randomGaufre->getRating(),
                                'category' => 'salee'
                            ];
                        }
                        break;
                    
                    case 'dessert':
                        // Combiner desserts (milkshakes) et gaufres sucrées
                        $pool = [];
                        foreach ($dessertRepo->findAll() as $d) {
                            $pool[] = ['entity' => $d, 'cat' => str_contains(strtolower($d->getName()), 'milkshake') ? 'milkshakes' : 'gaufres_sucrees'];
                        }
                        foreach ($gaufreRepo->findBy(['category' => 'sucree']) as $b) {
                            $pool[] = ['entity' => $b, 'cat' => 'gaufres_sucrees'];
                        }
                        if (!empty($pool)) {
                            $pick = $pool[array_rand($pool)];
                            $e = $pick['entity'];
                            $items[] = [
                                'name' => $e->getName(),
                                'image' => $e->getImage(),
                                'price' => $e->getPrice(),
                                'description' => $e->getDescription(),
                                'rating' => $e->getRating(),
                                'category' => $pick['cat']
                            ];
                        }
                        break;
                    
                    case 'boisson':
                        $allBoissons = $boissonRepo->findAll();
                        if (!empty($allBoissons)) {
                            $randomBoisson = $allBoissons[array_rand($allBoissons)];
                            $items[] = [
                                'name' => $randomBoisson->getName(),
                                'image' => $randomBoisson->getImage(),
                                'price' => $randomBoisson->getPrice(),
                                'description' => $randomBoisson->getDescription(),
                                'rating' => $randomBoisson->getRating(),
                                'category' => 'boissons_industrielles'
                            ];
                        }
                        break;
                }
            } else {
                // Mode par défaut: retourner 3 items (un de chaque type)
                // Récupérer tous les menus et en sélectionner un aléatoirement
                $allMenus = $menuRepo->findAll();
                if (!empty($allMenus)) {
                    $randomMenu = $allMenus[array_rand($allMenus)];
                    $items[] = [
                        'name' => $randomMenu->getName(),
                        'image' => $randomMenu->getImage(),
                        'price' => $randomMenu->getPrice(),
                        'description' => $randomMenu->getDescription(),
                        'rating' => $randomMenu->getRating(),
                        'category' => 'menus'
                    ];
                }

                // Récupérer toutes les gaufres et en sélectionner une aléatoirement
                $allGaufres = $gaufreRepo->findAll();
                if (!empty($allGaufres)) {
                    $randomGaufre = $allGaufres[array_rand($allGaufres)];
                    $items[] = [
                        'name' => $randomGaufre->getName(),
                        'image' => $randomGaufre->getImage(),
                        'price' => $randomGaufre->getPrice(),
                        'description' => $randomGaufre->getDescription(),
                        'rating' => $randomGaufre->getRating(),
                        'category' => $randomGaufre->getCategory()
                    ];
                }

                // Récupérer toutes les boissons et en sélectionner une aléatoirement
                $allBoissons = $boissonRepo->findAll();
                if (!empty($allBoissons)) {
                    $randomBoisson = $allBoissons[array_rand($allBoissons)];
                    $items[] = [
                        'name' => $randomBoisson->getName(),
                        'image' => $randomBoisson->getImage(),
                        'price' => $randomBoisson->getPrice(),
                        'description' => $randomBoisson->getDescription(),
                        'rating' => $randomBoisson->getRating(),
                        'category' => 'boissons'
                    ];
                }
            }

            return $this->json(['success' => !empty($items), 'items' => $items]);
        } catch (\Exception $e) {
            return $this->json(['error' => 'Une erreur s\'est produite: ' . $e->getMessage()], 500);
        }
    }
}
