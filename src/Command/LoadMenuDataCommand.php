<?php

namespace App\Command;

use App\Entity\Boisson;
use App\Entity\Dessert;
use App\Entity\Gaufre;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class LoadMenuDataCommand extends Command
{
    protected static $defaultName = 'app:load-menu-data';
    protected static $defaultDescription = 'Charge toutes les données du menu (gaufres, boissons, desserts) en base.';

    private EntityManagerInterface $em;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct();
        $this->em = $em;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // ── Vider les tables existantes ──────────────────────────────────
        $this->em->getConnection()->executeStatement('TRUNCATE TABLE gaufre, dessert, boissons RESTART IDENTITY CASCADE');
        $io->note('Tables vidées.');

        // ════════════════════════════════════════════════════════════════
        // GAUFRES
        // ════════════════════════════════════════════════════════════════
        $gaufres = [
            // --- Salées ---
            ['Gaufre 3 Fromages',           '/img/gaufre_3_fromages.png',           4.6, 'Emmental, chèvre frais et mozzarella fondante',                            '8.50 €',  'Gratuite', '10-15 min', 'salee'],
            ['Gaufre Brunch',               '/img/gaufre_brunch.png',               4.7, 'Bacon croustillant, œuf au plat, avocat, tomate',                          '9.50 €',  'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Carbonara',            '/img/gaufre_carbonara.png',            4.8, 'Lardons fumés, crème fraîche, parmesan, œuf coulant',                      '9.00 €',  'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Chili Beef',           '/img/gaufre_chili_beef.png',           4.7, 'Bœuf épicé, cheddar fondu, jalapeños, guacamole',                          '10.00 €', 'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Cordon Bleu',          '/img/gaufre_cordon_bleu.png',          4.5, 'Jambon, emmental fondu, chapelure croustillante',                          '9.00 €',  'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Croque Madame',        '/img/gaufre_croque_madame.png',        4.8, 'Jambon, gruyère fondu, béchamel, œuf au plat',                             '8.50 €',  'Gratuite', '10-15 min', 'salee'],
            ['Gaufre Montagnarde',          '/img/gaufre_montagnarde.png',          4.7, 'Raclette, pommes de terre, lardons, oignon confit',                        '10.50 €', 'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Océane',               '/img/gaufre_océane.png',               4.6, 'Crevettes, saumon fumé, cream cheese, aneth',                              '11.00 €', 'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Poulet Boucané',       '/img/gaufre_poulet_boucané.png',       4.9, 'Poulet fumé à la créole, oignons caramélisés, sauce chien',               '9.50 €',  'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Pulled Pork',          '/img/gaufre_pulled_pork.png',          4.8, 'Porc effiloché, sauce BBQ maison, coleslaw croquant',                      '10.00 €', 'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Soul Food',            '/img/gaufre_soul_food.png',            4.7, 'Poulet frit croustillant, miel, sauce piquante',                           '10.00 €', 'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Tartiflette',          '/img/gaufre_tartiflette.png',          4.8, 'Reblochon fondant, pommes de terre, lardons, crème',                       '10.50 €', 'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Thaï aux Crevettes',   '/img/gaufre_thaï_aux_crevettes.png',  4.6, 'Crevettes sautées, curry vert, lait de coco, basilic thaï',               '11.00 €', 'Gratuite', '15-20 min', 'salee'],
            ['Gaufre Végé Kréol',           '/img/gaufre_végé_kréol.png',           4.5, 'Légumes péyi grillés, gratin de christophine, sauce chien',                '8.50 €',  'Gratuite', '15-20 min', 'salee'],

            // --- Sucrées-Salées ---
            ['Gaufre Biquette',             '/img/gaufre_biquette.png',             4.7, 'Chèvre chaud, miel de fleurs, noix, roquette',                            '9.00 €',  'Gratuite', '10-15 min', 'sucree_salee'],
            ['Gaufre Brie & Miel',          '/img/gaufre_brie_&_miel.png',         4.6, "Brie fondant, miel d'acacia, noix de Grenoble",                            '9.00 €',  'Gratuite', '10-15 min', 'sucree_salee'],
            ['Gaufre Brunch Sucrée-Salée',  '/img/gaufre_brunch_sucree_salee.png',  4.8, "Bacon, œuf au plat, sirop d'érable, fromage fondant",                     '9.50 €',  'Gratuite', '15-20 min', 'sucree_salee'],
            ['Gaufre Canard Miel',          '/img/gaufre_canard_miel.png',          4.9, 'Magret de canard, sauce miel-soja, sésame torréfié',                       '11.50 €', 'Gratuite', '15-20 min', 'sucree_salee'],
            ['Gaufre Chèvre & Miel',        '/img/gaufre_chèvre_&_miel.png',       4.7, 'Fromage de chèvre fondant, miel, figues, noix',                            '9.00 €',  'Gratuite', '10-15 min', 'sucree_salee'],
            ['Gaufre Gorgonzola & Miel',    '/img/gaufre_gorgonzola_&_miel.png',   4.6, 'Gorgonzola crémeux, miel, poires, éclats de noix',                         '9.50 €',  'Gratuite', '10-15 min', 'sucree_salee'],
            ['Gaufre Magret Ananas',        '/img/gaufre_magret_ananas.png',        4.8, 'Magret de canard, ananas rôti, sauce aigre-douce',                         '11.50 €', 'Gratuite', '15-20 min', 'sucree_salee'],
            ['Gaufre Poulet Ananas',        '/img/gaufre_poulet_ananas.png',        4.7, 'Poulet grillé, ananas caramélisé, sauce teriyaki',                         '10.00 €', 'Gratuite', '15-20 min', 'sucree_salee'],

            // --- Sucrées ---
            ['Gaufre Amandine Cerise',      '/img/gaufre_amandine_cerise.png',      4.7, 'Frangipane, cerises confites, amandes effilées',                           '7.50 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Banane Nutella',       '/img/gaufre_banane_nutella.png',        4.9, 'Banane flambée, Nutella généreusement nappé, noisettes concassées',        '7.00 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Caramel Beurre Salé',  '/img/gaufre_caramel_beurre_sale.png',  4.8, 'Caramel au beurre salé, pommes sautées, crumble maison',                  '7.50 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Chai Poire',           '/img/gaufre_chai_poire.png',           4.6, 'Poires pochées, crème chai épicée, cannelle',                              '7.50 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Chantilly Fraise',     '/img/gaufre_chantilly_fraise.png',     4.8, 'Fraises fraîches, chantilly maison, coulis de fraise',                     '7.00 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Chocolat Noisette',    '/img/gaufre_chocolat_noisette.png',    4.7, 'Chocolat fondu, pralin croustillant, noisettes torréfiées',                '7.50 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Exotique Fraîcheur',   '/img/gaufre_exotique_fraicheur.png',   4.6, 'Mangue, fruit de la passion, coco râpée, menthe fraîche',                 '7.50 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Forêt Noire',          '/img/gaufre_foret_noire.png',          4.8, 'Chocolat noir, cerises amarena, chantilly, copeaux de chocolat',           '8.00 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Mont Blanc',           '/img/gaufre_mont_blanc.png',           4.7, 'Crème de marrons, chantilly, meringue croquante',                          '8.00 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Passion Coco',         '/img/gaufre_passion_coco.png',         4.8, 'Fruit de la passion, lait de coco, vanille bourbon',                      '7.50 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Pistache',             '/img/gaufre_pistache.png',             4.7, 'Crème pistache, framboises fraîches, éclats de pistache',                  '8.00 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Pomme Tatin',          '/img/gaufre_pomme_tatin.png',          4.8, 'Pommes caramélisées, crème vanille, cannelle',                             '7.50 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Spéculoos Pomme',      '/img/gaufre_speculoos_pomme.png',      4.6, 'Crème spéculoos, pommes sautées, caramel coulant',                        '7.50 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Vanille des Îles',     '/img/gaufre_vanille_iles.png',         4.8, 'Crème vanille bourbon, fruits tropicaux frais',                            '7.00 €',  'Gratuite', '10-15 min', 'sucree'],
            ['Gaufre Vanille Rhum',         '/img/gaufre_vanille_rhum.png',         4.9, 'Crème vanille, rhum vieux, raisins flambés',                               '8.50 €',  'Gratuite', '10-15 min', 'sucree'],
        ];

        foreach ($gaufres as [$name, $image, $rating, $desc, $price, $delivery, $time, $category]) {
            $b = (new Gaufre())
                ->setName($name)->setImage($image)->setRating($rating)
                ->setDescription($desc)->setPrice($price)
                ->setDelivery($delivery)->setTime($time)->setCategory($category);
            $this->em->persist($b);
        }

        // ════════════════════════════════════════════════════════════════
        // BOISSONS
        // ════════════════════════════════════════════════════════════════
        $boissons = [
            ['Coca-Cola',              '/img/coca_cola.png',          4.5, 'Le classique incontournable, servi bien frais ou sur glace pilée.',                              '1.50 €', 'Gratuite', 'Immédiat'],
            ['Fanta Orange',           '/img/fanta_orange.png',       4.4, 'Fanta orange pétillant et fruité, idéal pour se rafraîchir sous le soleil antillais.',            '1.50 €', 'Gratuite', 'Immédiat'],
            ['Sprite',                 '/img/sprite.png',             4.4, 'Limonade citron-citron vert légère et désaltérante, pétillante à souhait.',                       '1.50 €', 'Gratuite', 'Immédiat'],
            ['Orangina',               '/img/orangina.png',           4.5, "Boisson à base de jus d'orange avec pulpe, pétillante et naturellement fruitée.",                 '1.80 €', 'Gratuite', 'Immédiat'],
            ['Canada Dry',             '/img/eau.png',                4.3, 'Ginger ale sec et pétillant, légèrement aromatisé au gingembre.',                                '1.80 €', 'Gratuite', 'Immédiat'],
            ['Schweppes Agrumes',      '/img/eau.png',                4.4, 'Tonic aux agrumes pétillant et légèrement amer. Parfait nature ou en cocktail.',                 '1.80 €', 'Gratuite', 'Immédiat'],
            ['Ordinaire Original',     '/img/soda-ordinaire.jpg',     4.7, "Soda emblématique de Guadeloupe au goût unique et rafraîchissant.",                              '1.80 €', 'Gratuite', 'Immédiat'],
            ['Royal Soda Orange',      '/img/fanta_exotique.png',     4.6, "Boisson gazeuse aromatisée à l'orange, fabriquée en Martinique.",                                '1.80 €', 'Gratuite', 'Immédiat'],
            ['Colorado Iced Tea',      '/img/colorado_mangue.png',    4.5, 'Thé glacé saveur menthe-pêche, doux et rafraîchissant.',                                         '2.00 €', 'Gratuite', 'Immédiat'],
        ];

        foreach ($boissons as [$name, $image, $rating, $desc, $price, $delivery, $time]) {
            $b = (new Boisson())
                ->setName($name)->setImage($image)->setRating($rating)
                ->setDescription($desc)->setPrice($price)
                ->setDelivery($delivery)->setTime($time);
            $this->em->persist($b);
        }

        // ════════════════════════════════════════════════════════════════
        // DESSERTS
        // ════════════════════════════════════════════════════════════════
        $desserts = [
            ['Milkshake Banana Split',           '/img/milkshake_banana_split.png',           4.8, 'Banane, glace vanille, chocolat fondu, chantilly et cerise',           '6.50', 'Gratuite', '5-10 min'],
            ['Milkshake Brownie Blast',          '/img/milkshake_brownie_blast.png',          4.9, 'Chocolat intense, morceaux de brownie, crème onctueuse',               '7.00', 'Gratuite', '5-10 min'],
            ['Milkshake Caramel Popcorn',        '/img/milkshake_caramel_popcorn.png',        4.7, 'Caramel beurré, popcorn croustillant, crème fouettée',                 '7.00', 'Gratuite', '5-10 min'],
            ['Milkshake Choco Cacahuète',        '/img/milkshake_choco_cacahuete.png',        4.8, 'Chocolat noir, beurre de cacahuète, éclats de peanuts',               '7.00', 'Gratuite', '5-10 min'],
            ['Milkshake Cookies Cream',          '/img/milkshake_cookies_cream.png',          4.9, 'Oreo mixés, glace vanille, chantilly et cookie émietté',               '6.50', 'Gratuite', '5-10 min'],
            ['Milkshake Fraise Cheesecake',      '/img/milkshake_fraise_cheesecake.png',      4.8, 'Fraises fraîches, cream cheese, biscuit graham',                       '7.00', 'Gratuite', '5-10 min'],
            ['Milkshake Lotus Amandes',          '/img/milkshake_lotus_amandes.png',          4.7, 'Spéculoos Lotus, lait d\'amande, caramel et chantilly',               '7.00', 'Gratuite', '5-10 min'],
            ['Milkshake Matcha Sésame',          '/img/milkshake_matcha_sesame.png',          4.6, 'Thé matcha onctueux, sésame torréfié, lait crémeux',                  '7.50', 'Gratuite', '5-10 min'],
            ['Milkshake Myrtille Lavande',       '/img/milkshake_myrtille_lavande.png',       4.7, 'Myrtilles fraîches, touche de lavande, crème légère',                  '7.00', 'Gratuite', '5-10 min'],
            ['Milkshake Petit Beurre Framboise', '/img/milkshake_petit_beurre_framboise.png', 4.8, 'Petits beurres émiettés, framboises, crème vanillée',                  '6.50', 'Gratuite', '5-10 min'],
            ['Milkshake Spéculoos Caramel',      '/img/milkshake_speculoos_caramel.png',      4.9, 'Spéculoos croustillant, caramel coulant, chantilly',                   '7.00', 'Gratuite', '5-10 min'],
        ];

        foreach ($desserts as [$name, $image, $rating, $desc, $price, $delivery, $time]) {
            $d = (new Dessert())
                ->setName($name)->setImage($image)->setRating($rating)
                ->setDescription($desc)->setPrice($price)
                ->setDelivery($delivery)->setTime($time);
            $this->em->persist($d);
        }

        $this->em->flush();

        $io->success(sprintf(
            '%d gaufres, %d boissons et %d desserts insérés avec succès !',
            count($gaufres), count($boissons), count($desserts)
        ));

        return Command::SUCCESS;
    }
}
