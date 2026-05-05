<?php

namespace App\Controller;

use App\Entity\Boisson;
use App\Entity\Category;
use App\Entity\Gaufre;
use App\Entity\Dessert;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Repository\BoissonRepository;
use App\Repository\GaufreRepository;
use App\Repository\CategoryRepository;
use App\Repository\DessertRepository;
use App\Repository\IngredientRepository;
use App\Repository\MenuRepository;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/admin")
 */
class AdminController extends AbstractController
{
    // ========== DASHBOARD ==========

    /**
     * @Route("/", name="admin_dashboard")
     */
    public function dashboard(
        OrderRepository $orderRepo,
        CategoryRepository $catRepo,
        GaufreRepository $gaufreRepo,
        BoissonRepository $boissonRepo,
        DessertRepository $dessertRepo,
        MenuRepository $menuRepo,
        IngredientRepository $ingredientRepo
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $allOrders = $orderRepo->findAll();

        // Commandes par statut
        $statusCounts = [];
        $totalRevenue = 0.0;
        foreach ($allOrders as $o) {
            $s = $o->getStatus();
            $statusCounts[$s] = ($statusCounts[$s] ?? 0) + 1;
            if ($s !== 'Annulée') {
                $totalRevenue += $o->getTotal();
            }
        }

        // Revenus par jour (30 derniers jours)
        $revenueByDay = [];
        $now = new \DateTime();
        for ($i = 29; $i >= 0; $i--) {
            $d = (clone $now)->modify("-{$i} days")->format('d/m');
            $revenueByDay[$d] = 0.0;
        }
        foreach ($allOrders as $o) {
            if ($o->getStatus() === 'Annulée') continue;
            $d = $o->getCreatedAt()->format('d/m');
            if (isset($revenueByDay[$d])) {
                $revenueByDay[$d] += $o->getTotal();
            }
        }

        // Produits par catégorie
        $categories = $catRepo->findBy([], ['position' => 'ASC']);
        $productsByCategory = [];
        foreach ($categories as $cat) {
            $slug = $cat->getSlug();
            if (in_array($slug, ['supplements'])) continue;
            $count = count($gaufreRepo->findBy(['mainCategory' => $cat]))
                   + count($boissonRepo->findBy(['mainCategory' => $cat]))
                   + count($dessertRepo->findBy(['mainCategory' => $cat]));
            if (in_array($slug, ['menu', 'menus'])) {
                $count = count($menuRepo->findAll());
            }
            if ($count > 0) {
                $productsByCategory[$cat->getName()] = $count;
            }
        }

        // 5 dernières commandes
        $recentOrders = $orderRepo->findBy([], ['createdAt' => 'DESC'], 5);

        return $this->render('admin/dashboard.html.twig', [
            'ordersCount'        => count($allOrders),
            'categoriesCount'    => count($categories),
            'productsCount'      => count($gaufreRepo->findAll()) + count($boissonRepo->findAll()) + count($dessertRepo->findAll()) + count($menuRepo->findAll()),
            'ingredientsCount'   => count($ingredientRepo->findAll()),
            'totalRevenue'       => $totalRevenue,
            'statusCounts'       => $statusCounts,
            'revenueByDay'       => $revenueByDay,
            'productsByCategory' => $productsByCategory,
            'recentOrders'       => $recentOrders,
        ]);
    }

    // ========== CATEGORIES ==========

    /**
     * @Route("/categories", name="admin_categories")
     */
    public function categories(CategoryRepository $repo, GaufreRepository $gaufreRepo, BoissonRepository $boissonRepo, DessertRepository $dessertRepo, MenuRepository $menuRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $categories = $repo->findBy([], ['position' => 'ASC']);
        $products = [];
        foreach ($categories as $cat) {
            $id = $cat->getId();
            $items = [];
            foreach ($gaufreRepo->findBy(['mainCategory' => $cat]) as $p) {
                $items[] = ['name' => $p->getName(), 'price' => $p->getPrice(), 'type' => 'Gaufre'];
            }
            foreach ($boissonRepo->findBy(['mainCategory' => $cat]) as $p) {
                $items[] = ['name' => $p->getName(), 'price' => $p->getPrice(), 'type' => 'Boisson'];
            }
            foreach ($dessertRepo->findBy(['mainCategory' => $cat]) as $p) {
                $items[] = ['name' => $p->getName(), 'price' => $p->getPrice(), 'type' => 'Dessert'];
            }
            if (in_array(strtolower($cat->getSlug()), ['menu', 'menus'])) {
                foreach ($menuRepo->findAll() as $m) {
                    $items[] = ['name' => $m->getName(), 'price' => $m->getPrice(), 'type' => 'Menu'];
                }
            }
            $products[$id] = $items;
        }

        return $this->render('admin/categories.html.twig', [
            'categories' => $categories,
            'products'   => $products,
        ]);
    }

    /**
     * @Route("/categories/new", name="admin_category_new", methods={"GET","POST"})
     */
    public function categoryNew(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $cat = new Category();
            $cat->setName(trim($request->request->get('name', '')));
            $cat->setSlug(trim($request->request->get('slug', '')));
            $cat->setIcon(trim($request->request->get('icon', '')));
            $cat->setPosition((int) $request->request->get('position', 0));
            $em->persist($cat);
            try {
                $em->flush();
                $this->addFlash('success', 'Catégorie créée.');
                return $this->redirectToRoute('admin_categories');
            } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
                $this->addFlash('error', 'Ce slug existe déjà. Choisissez un slug unique.');
            }
        }

        return $this->render('admin/category_form.html.twig', ['category' => null]);
    }

    /**
     * @Route("/categories/{id}/edit", name="admin_category_edit", methods={"GET","POST"})
     */
    public function categoryEdit(int $id, Request $request, EntityManagerInterface $em, CategoryRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $cat = $repo->find($id);
        if (!$cat) { throw $this->createNotFoundException(); }

        if ($request->isMethod('POST')) {
            $cat->setName(trim($request->request->get('name', '')));
            $cat->setSlug(trim($request->request->get('slug', '')));
            $cat->setIcon(trim($request->request->get('icon', '')));
            $cat->setPosition((int) $request->request->get('position', 0));
            try {
                $em->flush();
                $this->addFlash('success', 'Catégorie modifiée.');
                return $this->redirectToRoute('admin_categories');
            } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException $e) {
                $this->addFlash('error', 'Ce slug existe déjà. Choisissez un slug unique.');
            }
        }

        return $this->render('admin/category_form.html.twig', ['category' => $cat]);
    }

    /**
     * @Route("/categories/{id}/delete", name="admin_category_delete", methods={"POST"})
     */
    public function categoryDelete(int $id, EntityManagerInterface $em, CategoryRepository $repo, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $cat = $repo->find($id);
        if ($cat) {
            $em->remove($cat);
            $em->flush();
            $this->addFlash('success', 'Catégorie supprimée.');
        }
        return $this->redirectToRoute('admin_categories');
    }

    // ========== PRODUITS ==========

    /**
     * @Route("/produits", name="admin_produits")
     */
    public function produits(GaufreRepository $gaufreRepo, BoissonRepository $boissonRepo, DessertRepository $dessertRepo, MenuRepository $menuRepo, CategoryRepository $catRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        // Regrouper tous les produits par catégorie
        $categories = $catRepo->findBy([], ['position' => 'ASC']);
        $grouped = [];
        $menuCatFound = false;
        foreach ($categories as $cat) {
            $items = [];
            foreach ($gaufreRepo->findBy(['mainCategory' => $cat]) as $p) {
                $items[] = ['entity' => $p, 'type' => 'gaufre'];
            }
            foreach ($boissonRepo->findBy(['mainCategory' => $cat]) as $p) {
                $items[] = ['entity' => $p, 'type' => 'boisson'];
            }
            foreach ($dessertRepo->findBy(['mainCategory' => $cat]) as $p) {
                $items[] = ['entity' => $p, 'type' => 'dessert'];
            }
            if (in_array(strtolower($cat->getSlug()), ['menu', 'menus'])) {
                foreach ($menuRepo->findAll() as $m) {
                    $items[] = ['entity' => $m, 'type' => 'menu'];
                }
                $menuCatFound = true;
            }
            $grouped[] = ['category' => $cat, 'products' => $items];
        }

        // Produits sans catégorie
        $uncategorized = [];
        foreach ($gaufreRepo->findBy(['mainCategory' => null]) as $p) {
            $uncategorized[] = ['entity' => $p, 'type' => 'gaufre'];
        }
        foreach ($boissonRepo->findBy(['mainCategory' => null]) as $p) {
            $uncategorized[] = ['entity' => $p, 'type' => 'boisson'];
        }
        foreach ($dessertRepo->findBy(['mainCategory' => null]) as $p) {
            $uncategorized[] = ['entity' => $p, 'type' => 'dessert'];
        }

        return $this->render('admin/produits.html.twig', [
            'grouped'       => $grouped,
            'uncategorized' => $uncategorized,
            'menus'         => $menuCatFound ? [] : $menuRepo->findAll(),
            'categories'    => $categories,
        ]);
    }

    /**
     * @Route("/produits/bulk-assign", name="admin_produits_bulk_assign", methods={"POST"})
     */
    public function bulkAssign(Request $request, EntityManagerInterface $em, CategoryRepository $catRepo, GaufreRepository $gaufreRepo, BoissonRepository $boissonRepo, DessertRepository $dessertRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $categoryId = $request->request->get('bulk_category');
        $cat = $categoryId ? $catRepo->find((int) $categoryId) : null;

        $selections = $request->request->all('products') ?? [];
        $count = 0;
        foreach ($selections as $key) {
            [$type, $id] = explode(':', $key, 2);
            $entity = null;
            if ($type === 'gaufre')  { $entity = $gaufreRepo->find((int) $id); }
            elseif ($type === 'boisson') { $entity = $boissonRepo->find((int) $id); }
            elseif ($type === 'dessert') { $entity = $dessertRepo->find((int) $id); }
            if ($entity) {
                $entity->setMainCategory($cat);
                $count++;
            }
        }
        $em->flush();

        $msg = $cat
            ? "{$count} produit(s) assigné(s) à « {$cat->getName()} »."
            : "{$count} produit(s) retirés de leur catégorie.";
        $this->addFlash('success', $msg);
        return $this->redirectToRoute('admin_produits');
    }

    /**
     * @Route("/produits/gaufre/new", name="admin_gaufre_new", methods={"GET","POST"})
     */
    public function gaufreNew(Request $request, EntityManagerInterface $em, CategoryRepository $catRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $gaufre = new Gaufre();
            $gaufre->setName(trim($request->request->get('name', '')));
            $gaufre->setDescription(trim($request->request->get('description', '')));
            $gaufre->setPrice(trim($request->request->get('price', '0')));
            $gaufre->setImage(trim($request->request->get('image', '')));
            $gaufre->setRating((float) $request->request->get('rating', 4.0));
            $gaufre->setDelivery(trim($request->request->get('delivery', 'Gratuite')));
            $gaufre->setTime(trim($request->request->get('time', '15-20 min')));
            $gaufre->setCategory(trim($request->request->get('category', 'precompose')));

            $catId = $request->request->get('main_category');
            if ($catId) {
                $gaufre->setMainCategory($catRepo->find((int) $catId));
            }

            $em->persist($gaufre);
            $em->flush();
            $this->addFlash('success', 'Produit créé.');
            return $this->redirectToRoute('admin_produits');
        }

        return $this->render('admin/produit_form.html.twig', [
            'product'    => null,
            'type'       => 'gaufre',
            'categories' => $catRepo->findBy([], ['position' => 'ASC']),
        ]);
    }

    /**
     * @Route("/produits/gaufre/{id}/edit", name="admin_gaufre_edit", methods={"GET","POST"})
     */
    public function gaufreEdit(int $id, Request $request, EntityManagerInterface $em, GaufreRepository $repo, CategoryRepository $catRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $gaufre = $repo->find($id);
        if (!$gaufre) { throw $this->createNotFoundException(); }

        if ($request->isMethod('POST')) {
            $gaufre->setName(trim($request->request->get('name', '')));
            $gaufre->setDescription(trim($request->request->get('description', '')));
            $gaufre->setPrice(trim($request->request->get('price', '0')));
            $gaufre->setImage(trim($request->request->get('image', '')));
            $gaufre->setRating((float) $request->request->get('rating', 4.0));
            $gaufre->setDelivery(trim($request->request->get('delivery', 'Gratuite')));
            $gaufre->setTime(trim($request->request->get('time', '15-20 min')));
            $gaufre->setCategory(trim($request->request->get('category', 'precompose')));

            $catId = $request->request->get('main_category');
            $gaufre->setMainCategory($catId ? $catRepo->find((int) $catId) : null);

            $em->flush();
            $this->addFlash('success', 'Produit modifié.');
            return $this->redirectToRoute('admin_produits');
        }

        return $this->render('admin/produit_form.html.twig', [
            'product'    => $gaufre,
            'type'       => 'gaufre',
            'categories' => $catRepo->findBy([], ['position' => 'ASC']),
        ]);
    }

    /**
     * @Route("/produits/gaufre/{id}/delete", name="admin_gaufre_delete", methods={"POST"})
     */
    public function gaufreDelete(int $id, EntityManagerInterface $em, GaufreRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $p = $repo->find($id);
        if ($p) { $em->remove($p); $em->flush(); $this->addFlash('success', 'Produit supprimé.'); }
        return $this->redirectToRoute('admin_produits');
    }

    /**
     * @Route("/produits/boisson/new", name="admin_boisson_new", methods={"GET","POST"})
     */
    public function boissonNew(Request $request, EntityManagerInterface $em, CategoryRepository $catRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $b = new Boisson();
            $b->setName(trim($request->request->get('name', '')));
            $b->setDescription(trim($request->request->get('description', '')));
            $b->setPrice(trim($request->request->get('price', '0')));
            $b->setImage(trim($request->request->get('image', '')));
            $b->setRating((float) $request->request->get('rating', 4.0));
            $b->setDelivery(trim($request->request->get('delivery', 'Gratuite')));
            $b->setTime(trim($request->request->get('time', '5 min')));

            $catId = $request->request->get('main_category');
            if ($catId) { $b->setMainCategory($catRepo->find((int) $catId)); }

            $em->persist($b);
            $em->flush();
            $this->addFlash('success', 'Boisson créée.');
            return $this->redirectToRoute('admin_produits');
        }

        return $this->render('admin/produit_form.html.twig', [
            'product'    => null,
            'type'       => 'boisson',
            'categories' => $catRepo->findBy([], ['position' => 'ASC']),
        ]);
    }

    /**
     * @Route("/produits/boisson/{id}/edit", name="admin_boisson_edit", methods={"GET","POST"})
     */
    public function boissonEdit(int $id, Request $request, EntityManagerInterface $em, BoissonRepository $repo, CategoryRepository $catRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $b = $repo->find($id);
        if (!$b) { throw $this->createNotFoundException(); }

        if ($request->isMethod('POST')) {
            $b->setName(trim($request->request->get('name', '')));
            $b->setDescription(trim($request->request->get('description', '')));
            $b->setPrice(trim($request->request->get('price', '0')));
            $b->setImage(trim($request->request->get('image', '')));
            $b->setRating((float) $request->request->get('rating', 4.0));
            $b->setDelivery(trim($request->request->get('delivery', 'Gratuite')));
            $b->setTime(trim($request->request->get('time', '5 min')));

            $catId = $request->request->get('main_category');
            $b->setMainCategory($catId ? $catRepo->find((int) $catId) : null);

            $em->flush();
            $this->addFlash('success', 'Boisson modifiée.');
            return $this->redirectToRoute('admin_produits');
        }

        return $this->render('admin/produit_form.html.twig', [
            'product'    => $b,
            'type'       => 'boisson',
            'categories' => $catRepo->findBy([], ['position' => 'ASC']),
        ]);
    }

    /**
     * @Route("/produits/boisson/{id}/delete", name="admin_boisson_delete", methods={"POST"})
     */
    public function boissonDelete(int $id, EntityManagerInterface $em, BoissonRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $p = $repo->find($id);
        if ($p) { $em->remove($p); $em->flush(); $this->addFlash('success', 'Boisson supprimée.'); }
        return $this->redirectToRoute('admin_produits');
    }

    /**
     * @Route("/produits/dessert/new", name="admin_dessert_new", methods={"GET","POST"})
     */
    public function dessertNew(Request $request, EntityManagerInterface $em, CategoryRepository $catRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $d = new Dessert();
            $d->setName(trim($request->request->get('name', '')));
            $d->setDescription(trim($request->request->get('description', '')));
            $d->setPrice(trim($request->request->get('price', '0')));
            $d->setImage(trim($request->request->get('image', '')));
            $d->setRating((float) $request->request->get('rating', 4.0));
            $d->setDelivery(trim($request->request->get('delivery', 'Gratuite')));
            $d->setTime(trim($request->request->get('time', '10 min')));

            $catId = $request->request->get('main_category');
            if ($catId) { $d->setMainCategory($catRepo->find((int) $catId)); }

            $em->persist($d);
            $em->flush();
            $this->addFlash('success', 'Dessert créé.');
            return $this->redirectToRoute('admin_produits');
        }

        return $this->render('admin/produit_form.html.twig', [
            'product'    => null,
            'type'       => 'dessert',
            'categories' => $catRepo->findBy([], ['position' => 'ASC']),
        ]);
    }

    /**
     * @Route("/produits/dessert/{id}/edit", name="admin_dessert_edit", methods={"GET","POST"})
     */
    public function dessertEdit(int $id, Request $request, EntityManagerInterface $em, DessertRepository $repo, CategoryRepository $catRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $d = $repo->find($id);
        if (!$d) { throw $this->createNotFoundException(); }

        if ($request->isMethod('POST')) {
            $d->setName(trim($request->request->get('name', '')));
            $d->setDescription(trim($request->request->get('description', '')));
            $d->setPrice(trim($request->request->get('price', '0')));
            $d->setImage(trim($request->request->get('image', '')));
            $d->setRating((float) $request->request->get('rating', 4.0));
            $d->setDelivery(trim($request->request->get('delivery', 'Gratuite')));
            $d->setTime(trim($request->request->get('time', '10 min')));

            $catId = $request->request->get('main_category');
            $d->setMainCategory($catId ? $catRepo->find((int) $catId) : null);

            $em->flush();
            $this->addFlash('success', 'Dessert modifié.');
            return $this->redirectToRoute('admin_produits');
        }

        return $this->render('admin/produit_form.html.twig', [
            'product'    => $d,
            'type'       => 'dessert',
            'categories' => $catRepo->findBy([], ['position' => 'ASC']),
        ]);
    }

    /**
     * @Route("/produits/dessert/{id}/delete", name="admin_dessert_delete", methods={"POST"})
     */
    public function dessertDelete(int $id, EntityManagerInterface $em, DessertRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $p = $repo->find($id);
        if ($p) { $em->remove($p); $em->flush(); $this->addFlash('success', 'Dessert supprimé.'); }
        return $this->redirectToRoute('admin_produits');
    }

    // ========== MENUS ==========

    /**
     * @Route("/produits/menu/new", name="admin_menu_new", methods={"GET","POST"})
     */
    public function menuNew(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $m = new Menu();
            $m->setName(trim($request->request->get('name', '')));
            $m->setDescription(trim($request->request->get('description', '')));
            $m->setPrice(trim($request->request->get('price', '0')));
            $m->setImage(trim($request->request->get('image', '')));
            $m->setRating((float) $request->request->get('rating', 4.5));
            $m->setDelivery(trim($request->request->get('delivery', 'Gratuite')));
            $m->setTime(trim($request->request->get('time', '15-20 min')));
            $m->setBadge(trim($request->request->get('badge', '')));

            $em->persist($m);
            $em->flush();
            $this->addFlash('success', 'Menu créé.');
            return $this->redirectToRoute('admin_produits');
        }

        return $this->render('admin/produit_form.html.twig', [
            'product'    => null,
            'type'       => 'menu',
            'categories' => [],
        ]);
    }

    /**
     * @Route("/produits/menu/{id}/edit", name="admin_menu_edit", methods={"GET","POST"})
     */
    public function menuEdit(int $id, Request $request, EntityManagerInterface $em, MenuRepository $menuRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $m = $menuRepo->find($id);
        if (!$m) { throw $this->createNotFoundException(); }

        if ($request->isMethod('POST')) {
            $m->setName(trim($request->request->get('name', '')));
            $m->setDescription(trim($request->request->get('description', '')));
            $m->setPrice(trim($request->request->get('price', '0')));
            $m->setImage(trim($request->request->get('image', '')));
            $m->setRating((float) $request->request->get('rating', 4.5));
            $m->setDelivery(trim($request->request->get('delivery', 'Gratuite')));
            $m->setTime(trim($request->request->get('time', '15-20 min')));
            $m->setBadge(trim($request->request->get('badge', '')));

            $em->flush();
            $this->addFlash('success', 'Menu modifié.');
            return $this->redirectToRoute('admin_produits');
        }

        return $this->render('admin/produit_form.html.twig', [
            'product'    => $m,
            'type'       => 'menu',
            'categories' => [],
        ]);
    }

    /**
     * @Route("/produits/menu/{id}/delete", name="admin_menu_delete", methods={"POST"})
     */
    public function menuDelete(int $id, EntityManagerInterface $em, MenuRepository $menuRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $m = $menuRepo->find($id);
        if ($m) { $em->remove($m); $em->flush(); $this->addFlash('success', 'Menu supprimé.'); }
        return $this->redirectToRoute('admin_produits');
    }

    // ========== INGREDIENTS / OPTIONS ==========

    /**
     * @Route("/ingredients", name="admin_ingredients")
     */
    public function ingredients(IngredientRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('admin/ingredients.html.twig', [
            'ingredients' => $repo->findBy([], ['name' => 'ASC']),
        ]);
    }

    /**
     * @Route("/ingredients/new", name="admin_ingredient_new", methods={"GET","POST"})
     */
    public function ingredientNew(Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $ing = new Ingredient();
            $ing->setName(trim($request->request->get('name', '')));
            $ing->setPrice((float) $request->request->get('price', 0));
            $ing->setType(trim($request->request->get('type', 'ingredient')));
            $ing->setAvailable($request->request->has('available'));
            $em->persist($ing);
            $em->flush();
            $this->addFlash('success', 'Option/ingrédient créé.');
            return $this->redirectToRoute('admin_ingredients');
        }

        return $this->render('admin/ingredient_form.html.twig', ['ingredient' => null]);
    }

    /**
     * @Route("/ingredients/{id}/edit", name="admin_ingredient_edit", methods={"GET","POST"})
     */
    public function ingredientEdit(int $id, Request $request, EntityManagerInterface $em, IngredientRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $ing = $repo->find($id);
        if (!$ing) { throw $this->createNotFoundException(); }

        if ($request->isMethod('POST')) {
            $ing->setName(trim($request->request->get('name', '')));
            $ing->setPrice((float) $request->request->get('price', 0));
            $ing->setType(trim($request->request->get('type', 'ingredient')));
            $ing->setAvailable($request->request->has('available'));
            $em->flush();
            $this->addFlash('success', 'Option/ingrédient modifié.');
            return $this->redirectToRoute('admin_ingredients');
        }

        return $this->render('admin/ingredient_form.html.twig', ['ingredient' => $ing]);
    }

    /**
     * @Route("/ingredients/{id}/delete", name="admin_ingredient_delete", methods={"POST"})
     */
    public function ingredientDelete(int $id, EntityManagerInterface $em, IngredientRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $ing = $repo->find($id);
        if ($ing) { $em->remove($ing); $em->flush(); $this->addFlash('success', 'Option supprimée.'); }
        return $this->redirectToRoute('admin_ingredients');
    }

    // ========== COMMANDES ==========

    /**
     * @Route("/commandes", name="admin_commandes")
     */
    public function commandes(OrderRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('admin/commandes.html.twig', [
            'orders' => $repo->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    /**
     * @Route("/commandes/{id}", name="admin_commande_detail")
     */
    public function commandeDetail(int $id, OrderRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        $order = $repo->find($id);
        if (!$order) { throw $this->createNotFoundException(); }

        return $this->render('admin/commande_detail.html.twig', ['order' => $order]);
    }
}
