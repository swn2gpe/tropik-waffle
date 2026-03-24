<?php

namespace App\Command;

use App\Entity\Boisson;
use App\Entity\Bokit;
use App\Entity\Dessert;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class LoadMenuDataCommand extends Command
{
    protected static $defaultName = 'app:load-menu-data';
    protected static $defaultDescription = 'Charge toutes les données du menu (bokits, boissons, desserts) en base.';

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
        $this->em->getConnection()->executeStatement('TRUNCATE TABLE bokit, dessert, boissons RESTART IDENTITY CASCADE');
        $io->note('Tables vidées.');

        // ════════════════════════════════════════════════════════════════
        // BOKITS SIGNATURES
        // ════════════════════════════════════════════════════════════════
        $bokits = [
            // --- Signatures ---
            ['Bokit Complet Jambon',     'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.5, 'Oeufs + Jambon + Fromage + Saucisses + Jambon',     '4.50 €',  'Frais de livraison : 0.99 €', '10-20 min', 'precompose'],
            ['Bokit Complet Fromage',    'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Bokit_au_poulet_02.jpg/800px-Bokit_au_poulet_02.jpg', 4.4, 'Oeufs + Jambon + Fromage + Saucisses + Fromage',    '4.00 €',  'Frais de livraison : 0.99 €', '10-20 min', 'precompose'],
            ['Bokit Complet Steack',     'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.7, 'Oeufs + Jambon + Fromage + Saucisses + Steack',     '5.50 €', 'Frais de livraison : 0.99 €', '15-25 min', 'precompose'],
            ['Bokit Complet Saucisses',  'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Bokit_au_poulet_02.jpg/800px-Bokit_au_poulet_02.jpg', 4.6, 'Oeufs + Jambon + Fromage + Saucisses + Saucisses',  '5.00 €',  'Frais de livraison : 0.99 €', '15-25 min', 'precompose'],
            ['Bokit Complet Merguez',    'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.8, 'Oeufs + Jambon + Fromage + Saucisses + Merguez',    '5.50 €', 'Frais de livraison : 0.99 €', '15-25 min', 'precompose'],
            ['Bokit Complet Poulet',     'https://upload.wikimedia.org/wikipedia/commons/thumb/a/ae/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.9, 'Oeufs + Jambon + Fromage + Saucisses + Poulet',     '6.00 €', 'Frais de livraison : 0.99 €', '15-25 min', 'precompose'],
            ['Bokit Morue',              'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.8, 'Morue + Crudités + Sauce au choix',                 '5.50 €',  'Frais de livraison : 0.99 €', '15-25 min', 'precompose'],
            ['Bokit Thon',               'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Bokit_au_poulet_02.jpg/800px-Bokit_au_poulet_02.jpg', 4.5, 'Thon + Crudités + Sauce au choix',                  '4.50 €',  'Frais de livraison : 0.99 €', '15-25 min', 'precompose'],
            ['Bokit Complet Corn Beef',  'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Bokit_au_poulet_02.jpg/800px-Bokit_au_poulet_02.jpg', 4.6, 'Oeufs + Jambon + Fromage + Saucisses + Corn Beef',  '5.50 €', 'Frais de livraison : 0.99 €', '15-25 min', 'precompose'],
            ['Bokit Complet Agneau',     'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.7, 'Oeufs + Jambon + Fromage + Saucisses + Agneau',     '6.50 €', 'Frais de livraison : 0.99 €', '20-30 min', 'precompose'],
            ['Bokit Complet Kebab',      'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Bokit_au_poulet_02.jpg/800px-Bokit_au_poulet_02.jpg', 4.8, 'Oeufs + Jambon + Fromage + Saucisses + Kebab',      '6.00 €', 'Frais de livraison : 0.99 €', '15-25 min', 'precompose'],
            ['Bokit Complet Lapin',      'https://upload.wikimedia.org/wikipedia/commons/thumb/a/ae/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.9, 'Oeufs + Jambon + Fromage + Saucisses + Lapin',      '7.00 €', 'Frais de livraison : 0.99 €', '20-30 min', 'precompose'],
            // --- Complet sur mesure ---
            ['Bokit Complet à composer',       'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.9, 'Oeufs + Jambon + Fromage + Saucisses + 1 Viande au choix + 3 Crudités + 2 Sauces', 'À partir de 6.00 €', 'Frais de livraison : 0.99 €', '15-25 min', 'custom_complet'],
            ['Bokit Complet Double Viande',     'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Bokit_au_poulet_02.jpg/800px-Bokit_au_poulet_02.jpg', 4.8, 'Oeufs + Jambon + Fromage + Saucisses + 2 Viandes au choix + 3 Crudités + 2 Sauces', 'À partir de 7.50 €', 'Frais de livraison : 0.99 €', '20-30 min', 'custom_complet'],
            // --- Classique sur mesure ---
            ['Bokit Classique à composer', 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c3/Bokit_au_poulet_01.jpg/800px-Bokit_au_poulet_01.jpg', 4.9, '1 Viande au choix + 3 Crudités + 2 Sauces',  'À partir de 4.00 €', 'Frais de livraison : 0.99 €', '15-25 min', 'custom'],
            ['Bokit Double Viande',        'https://upload.wikimedia.org/wikipedia/commons/thumb/2/22/Bokit_au_poulet_02.jpg/800px-Bokit_au_poulet_02.jpg', 4.8, '2 Viandes au choix + 3 Crudités + 2 Sauces', 'À partir de 5.50 €', 'Frais de livraison : 0.99 €', '15-25 min', 'custom'],
        ];

        foreach ($bokits as [$name, $image, $rating, $desc, $price, $delivery, $time, $category]) {
            $b = (new Bokit())
                ->setName($name)->setImage($image)->setRating($rating)
                ->setDescription($desc)->setPrice($price)
                ->setDelivery($delivery)->setTime($time)->setCategory($category);
            $this->em->persist($b);
        }

        // ════════════════════════════════════════════════════════════════
        // BOISSONS
        // ════════════════════════════════════════════════════════════════
        $boissons = [
            ['Ti-Punch',               'https://i1.wp.com/voilescaraibes.com/wp-content/uploads/2017/02/DestinationGuadeloupe7.jpg?fit=960%2C384',                       4.9, 'Le cocktail antillais par excellence : rhum blanc agricole, citron vert et sucre de canne.',                                          '2.50 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Planteur',               'https://piedsdanslesable.fr/wp-content/uploads/2024/05/longueteau-planteur.jpg',                                                4.8, 'Rhum, jus de fruits exotiques (maracudja, goyave, orange) et sirop de canne. Fruité et ensoleillé.',                                   '3.00 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Jus de Canne Frais',     'https://lapalmaisland.com/fr/wp-content/uploads/sites/4/2023/11/jus-de-guarapo-naturel.webp',                                     4.9, 'Jus de canne à sucre pressé à la minute, pur et naturel. La boisson des marchés antillais.',                                          '2.00 €', 'Frais de livraison : 0.99 €', '5-10 min'],
            ['Jus de Maracudja',       'https://anaca3.com/wp-content/uploads/2018/05/combien-de-calories-dans-un-jus-de-fruits-de-la-passion-702x336.jpg',             4.8, 'Jus de fruit de la passion frais, légèrement sucré, acidulé et délicieusement exotique.',                                             '2.00 €', 'Frais de livraison : 0.99 €', '5-10 min'],
            ['Jus de Goyave',          'https://img.freepik.com/photos-premium/delicieux-jus-goyave-rouge-cote-tranche-goyave-arriere-plan-goyaves-feuilles-bois-rustique_208861-4.jpg', 4.7, 'Nectar de goyave rose onctueuse, doux et parfumé, typique des îles.',                                                  '2.00 €', 'Frais de livraison : 0.99 €', '5-10 min'],
            ['Jus de Corossol',        'https://image.tuasaude.com/media/article/pq/id/graviola_29911.jpg?width=686&height=487',                                           4.8, 'Jus de soursop (corossol) crémeux et légèrement sucré. Saveur unique des Antilles.',                                                  '2.50 €', 'Frais de livraison : 0.99 €', '5-10 min'],
            ['Eau de Coco Fraîche',    'https://images.ctfassets.net/etdek7frp0ue/4EcHQdUYYCYlYAcu8ICGe1/f43e51aa8ba3474947a442f3d51ed8d3/Article_blog__57_.jpg',        4.9, 'Eau de coco verte servie dans la noix, naturellement hydratante et rafraîchissante.',                                                 '2.00 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ["Shrub (Liqueur d'Orange)",'https://www.lesrhumsdumonde.com/img/cms/Punch%20Liqueur%20Shrubb_1_1.png',                                                     4.7, "Liqueur antillaise à base de zestes d'orange et de rhum vieux. Digestif traditionnel de Noël.",                                       '3.50 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Jus de Groseille',       'https://kreyolida.com/wp-content/uploads/Groseilles-sechees-bissap-Tropik-250g-en-ligne-600x600.webp',                            4.6, "Boisson à base de fleurs d'hibiscus (oseille de Guinée), fraîche et acidulée. Le \"jus de groseille\" emblématique des Antilles.",    '1.50 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Punch Coco',             'https://cache.marieclaire.fr/data/photo/w1000_c17/cuisine/i13_ratrap_img1/49007230.jpg',                                           4.8, 'Rhum blanc, crème de coco, lait de coco et une touche de vanille. Doux et envoûtant.',                                                '3.00 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Coca-Cola',              'https://musclepower.fr/hpeciai/86170748fd242b5b76fc88da424f7c6e/fre_pl_THE-COCA-COLA-COMPANY-Coca-Cola-500ml-38973_1.jpg',          4.5, 'Le classique incontournable, servi bien frais ou sur glace pilée.',                                                                   '1.50 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Fanta Orange',           'https://halalcourses.com/637-large_default/fanta-orange.jpg',                                                                      4.4, 'Fanta orange pétillant et fruité, idéal pour se rafraîchir sous le soleil antillais.',                                                '1.50 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Sprite',                 'https://selfdrinks.com/33630-thickbox_default/sprite-125l-pack-de-6.jpg',                                                          4.4, 'Limonade citron-citron vert légère et désaltérante, pétillante à souhait.',                                                          '1.50 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Orangina',               'https://media.houra.fr/ART-IMG-XL/54/06/3249760000654-12.jpg',                                                                    4.5, "Boisson à base de jus d'orange avec pulpe, pétillante et naturellement fruitée.",                                                    '1.80 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Canada Dry',             'https://media.houra.fr/ART-IMG-360/78/03/3124480000378/xlarge/3124480000378_000.jpg',                                              4.3, 'Ginger ale sec et pétillant, légèrement aromatisé au gingembre. Idéal pour accompagner un repas.',                                    '1.80 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Schweppes Agrumes',      'https://www.valgourmand.com/42947-superlarge_default/schweppes-agrumes-pet-50cl.jpg',                                              4.4, 'Tonic aux agrumes pétillant et légèrement amer. Parfait nature ou en cocktail avec du rhum.',                                        '1.80 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Ordinaire Original',     'https://www.dominocho.com/5853-large_default/ordinaire-original-bouteille-50cl-guadeloupe.jpg',                                    4.7, "Soda emblématique de Guadeloupe au goût unique et rafraîchissant. Une bouteille 50cl de la boisson culte des Antilles.",              '1.80 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Royal Soda Orange',      'https://www.dominocho.com/5857-medium_default/royal-soda-orange-boisson-gazeuse-aromatisee-50cl-martinique.jpg',                   4.6, 'Boisson gazeuse aromatisée à l\'orange, fabriquée en Martinique. Pétillante, fruitée et typiquement caribéenne.',                    '1.80 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
            ['Colorado Iced Tea',      'https://ouestdeal-guyane.fr/3173-large_default/colorado-iced-tea-menthe-peche-500-ml.jpg',                                         4.5, 'Thé glacé saveur menthe-pêche, doux et rafraîchissant. La pause boisson idéale sous les tropiques.',                                  '2.00 €', 'Frais de livraison : 0.99 €', 'Immédiat'],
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
            ['Sorbet Coco',             'https://images.radio-canada.ca/v1/alimentation/recette/4x3/sorbet-lait-coco.jpg',                                                                            4.9, 'Le traditionnel sorbet coco antillais, onctueux et parfumé (cannelle, muscade, zeste citron vert).',  '2.50 €', 'Frais de livraison : 0.99 €', '5-15 min'],
            ['Sorbet Goyave',           'https://recette.supertoinette.com/new/2024-05/sorbet-goyave-1x1x-1200.webp',                                                                                 4.7, 'Sorbet fruité à la goyave rose, douceur exotique garantie.',                                           '2.50 €', 'Frais de livraison : 0.99 €', '5-15 min'],
            ['Sorbet Avocat',           'https://images.squarespace-cdn.com/content/v1/5f1f4e10fe037b14f55d6ea7/1598444934318-6ANE1VNFYZIES7KFN2NA/glace%2Bavocat.jpg',                               4.8, "Une spécialité surprenante et délicieuse, à base d'avocat frais.",                                     '3.00 €', 'Frais de livraison : 0.99 €', '5-15 min'],
            ['Chichi (Sucre ou Chocolat)','https://i.ytimg.com/vi/kopl7WBRKNo/maxresdefault.jpg',                                                                                                     4.6, 'Beignets longs croustillants, saupoudrés de sucre ou nappés de chocolat.',                             '2.00 €', 'Frais de livraison : 0.99 €', '10-20 min'],
            ['Sinobol (Snowball)',       'https://karibbeancars.fr/wp-content/uploads/2019/01/Sinobol-de-Guadeloupe.jpg',                                                                             4.5, 'Glace pilée arrosée de sirop (menthe, grenadine, orgeat...). Rafraîchissant !',                         '1.50 €', 'Frais de livraison : 0.99 €', '5-10 min'],
            ['Sik a Coco (Sucre à Coco)','https://www.maxetlisa.com/wp-content/uploads/2020/10/IMG-9088-1170x660.jpg',                                                                               4.8, 'Confiserie traditionnelle à base de noix de coco râpée et de sucre de canne.',                         '1.50 €', 'Frais de livraison : 0.99 €', 'Livraison immédiate'],
            ['Doucelette',              'https://www.douxcaprices.com/wp-content/uploads/2020/09/Doucelette_Doux-Caprices.jpg',                                                                      4.7, 'Fondant au lait de coco sucré, une douceur incontournable.',                                           '1.50 €', 'Frais de livraison : 0.99 €', 'Livraison immédiate'],
            ['Kassav (Cassave)',         'https://laterresurson31.fr/wp-content/uploads/2020/05/garniture-cassave-guadeloupe.jpg',                                                                    4.6, 'Galette de manioc traditionnelle, nature ou fourrée coco/confiture.',                                  '2.00 €', 'Frais de livraison : 0.99 €', 'Livraison immédiate'],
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
            '%d bokits, %d boissons et %d desserts insérés avec succès !',
            count($bokits), count($boissons), count($desserts)
        ));

        return Command::SUCCESS;
    }
}
