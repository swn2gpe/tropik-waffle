<?php

namespace App\Controller;

use App\Entity\Bokit;
use App\Entity\Offer;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class AuthController extends AbstractController
{
    /**
     * @Route("/connexion", name="app_login")
     */
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_profil');
        }

        return $this->render('auth/login.html.twig', [
            'error'         => $authenticationUtils->getLastAuthenticationError(),
            'last_username' => $authenticationUtils->getLastUsername(),
        ]);
    }

    /**
     * @Route("/deconnexion", name="app_logout")
     */
    public function logout(): void
    {
        // Géré automatiquement par Symfony Security
    }

    /**
     * @Route("/inscription", name="app_register")
     */
    public function register(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em,
        UserRepository $userRepo
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_profil');
        }

        $error = null;
        $formData = [];

        if ($request->isMethod('POST')) {
            $formData = [
                'firstName' => trim($request->request->get('firstName', '')),
                'lastName'  => trim($request->request->get('lastName', '')),
                'email'     => trim($request->request->get('email', '')),
                'phone'     => trim($request->request->get('phone', '')),
                'password'  => $request->request->get('password', ''),
                'confirm'   => $request->request->get('confirm', ''),
            ];

            if (empty($formData['email']) || empty($formData['password'])) {
                $error = 'L\'email et le mot de passe sont obligatoires.';
            } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Adresse email invalide.';
            } elseif (strlen($formData['password']) < 6) {
                $error = 'Le mot de passe doit contenir au moins 6 caractères.';
            } elseif ($formData['password'] !== $formData['confirm']) {
                $error = 'Les mots de passe ne correspondent pas.';
            } elseif ($userRepo->findOneBy(['email' => $formData['email']])) {
                $error = 'Un compte existe déjà avec cet email.';
            } else {
                $user = new User();
                $user->setEmail($formData['email'])
                     ->setFirstName($formData['firstName'] ?: null)
                     ->setLastName($formData['lastName'] ?: null)
                     ->setPhone($formData['phone'] ?: null)
                     ->setPassword($hasher->hashPassword($user, $formData['password']));

                $em->persist($user);
                $em->flush();

                $this->addFlash('success', 'Compte créé avec succès ! Connectez-vous.');
                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('auth/register.html.twig', [
            'error'    => $error,
            'formData' => $formData,
        ]);
    }

    /**
     * @Route("/compte/profil", name="app_profil")
     */
    public function profil(
        Request $request,
        UserPasswordHasherInterface $hasher,
        EntityManagerInterface $em
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $error   = null;
        $success = null;

        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');

            if ($action === 'upload_photo') {
                $file = $request->files->get('photo');
                if ($file) {
                    $ext      = $file->getClientOriginalExtension() ?: 'jpg';
                    $filename = 'user_' . $user->getId() . '_' . uniqid() . '.' . $ext;
                    $dir      = $this->getParameter('kernel.project_dir') . '/public/img/profiles';
                    if (!is_dir($dir)) { mkdir($dir, 0777, true); }
                    $file->move($dir, $filename);
                    // Supprimer l'ancienne photo si elle existe
                    if ($user->getPhoto()) {
                        $old = $dir . '/' . $user->getPhoto();
                        if (file_exists($old)) { unlink($old); }
                    }
                    $user->setPhoto($filename);
                    $em->flush();
                    $success = 'Photo de profil mise à jour.';
                } else {
                    $error = 'Veuillez sélectionner une image.';
                }
            } elseif ($action === 'update_info') {
                $user->setFirstName(trim($request->request->get('firstName', '')) ?: null)
                     ->setLastName(trim($request->request->get('lastName', '')) ?: null)
                     ->setPhone(trim($request->request->get('phone', '')) ?: null);
                $em->flush();
                $success = 'Informations mises à jour.';
            } elseif ($action === 'change_password') {
                $current = $request->request->get('currentPassword', '');
                $new     = $request->request->get('newPassword', '');
                $confirm = $request->request->get('confirmPassword', '');

                if (!$hasher->isPasswordValid($user, $current)) {
                    $error = 'Mot de passe actuel incorrect.';
                } elseif (strlen($new) < 6) {
                    $error = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
                } elseif ($new !== $confirm) {
                    $error = 'Les nouveaux mots de passe ne correspondent pas.';
                } else {
                    $user->setPassword($hasher->hashPassword($user, $new));
                    $em->flush();
                    $success = 'Mot de passe mis à jour.';
                }
            } elseif ($action === 'add_bokit') {
                $this->denyAccessUnlessGranted('ROLE_ADMIN');

                $name        = trim($request->request->get('name', ''));
                $image       = trim($request->request->get('image', ''));
                $rating      = (float) $request->request->get('rating', 4.5);
                $description = trim($request->request->get('description', ''));
                $price       = trim($request->request->get('price', ''));
                $delivery    = trim($request->request->get('delivery', ''));
                $time        = trim($request->request->get('time', ''));
                $category    = $request->request->get('category', '');

                $validCategories = ['precompose', 'custom_complet', 'custom'];
                if (empty($name) || empty($image) || empty($description) || empty($price) || empty($category)) {
                    $error = 'Tous les champs obligatoires (*) doivent être remplis.';
                } elseif (!in_array($category, $validCategories, true)) {
                    $error = 'Catégorie invalide.';
                } elseif ($rating < 0 || $rating > 5) {
                    $error = 'La note doit être comprise entre 0 et 5.';
                } else {
                    $bokit = new Bokit();
                    $bokit->setName($name)
                          ->setImage($image)
                          ->setRating($rating)
                          ->setDescription($description)
                          ->setPrice($price)
                          ->setDelivery($delivery ?: 'Frais de livraison : 0.99 €')
                          ->setTime($time ?: '15-25 min')
                          ->setCategory($category);
                    $em->persist($bokit);
                    $em->flush();
                    $success = 'Bokit "' . htmlspecialchars($name) . '" ajouté avec succès !';
                }
            } elseif ($action === 'add_gaufre') {
                $this->denyAccessUnlessGranted('ROLE_ADMIN');

                $name        = trim($request->request->get('name', ''));
                $image       = trim($request->request->get('image', ''));
                $rating      = (float) $request->request->get('rating', 4.5);
                $description = trim($request->request->get('description', ''));
                $price       = trim($request->request->get('price', ''));
                $delivery    = trim($request->request->get('delivery', ''));
                $time        = trim($request->request->get('time', ''));
                $category    = $request->request->get('category', '');

                $validCategories = ['salee', 'sucree_salee'];
                if (empty($name) || empty($image) || empty($description) || empty($price) || empty($category)) {
                    $error = 'Tous les champs obligatoires (*) doivent être remplis.';
                } elseif (!in_array($category, $validCategories, true)) {
                    $error = 'Catégorie invalide.';
                } elseif ($rating < 0 || $rating > 5) {
                    $error = 'La note doit être comprise entre 0 et 5.';
                } else {
                    $gaufre = new Bokit();
                    $gaufre->setName($name)
                           ->setImage($image)
                           ->setRating($rating)
                           ->setDescription($description)
                           ->setPrice($price)
                           ->setDelivery($delivery ?: 'Inclus')
                           ->setTime($time ?: '8 min')
                           ->setCategory($category);
                    $em->persist($gaufre);
                    $em->flush();
                    $success = 'Gaufre "' . htmlspecialchars($name) . '" ajoutée avec succès !';
                }
            } elseif ($action === 'add_offer') {
                $this->denyAccessUnlessGranted('ROLE_ADMIN');

                $title        = trim($request->request->get('title', ''));
                $theme        = trim($request->request->get('theme', ''));
                $description  = trim($request->request->get('description', ''));
                $priceDisplay = trim($request->request->get('price_display', ''));
                $subDisplay   = trim($request->request->get('sub_display', ''));
                $icon         = trim($request->request->get('icon', ''));
                $buttonText   = trim($request->request->get('button_text', ''));

                if (empty($title) || empty($theme) || empty($description) || empty($priceDisplay) || empty($icon) || empty($buttonText)) {
                    $error = 'Veuillez remplir tous les champs obligatoires (*).';
                } else {
                    $offer = new Offer();
                    $offer->setTitle($title)
                          ->setTheme($theme)
                          ->setDescription($description)
                          ->setPriceDisplay($priceDisplay)
                          ->setSubDisplay($subDisplay ?: null)
                          ->setIcon($icon)
                          ->setButtonText($buttonText);
                    
                    $em->persist($offer);
                    $em->flush();
                    $success = 'Offre "' . htmlspecialchars($title) . '" ajoutée avec succès !';
                }
            } elseif ($action === 'add_card') {
                $cardNumber = trim($request->request->get('card_number', ''));
                $cardExpiry = trim($request->request->get('card_expiry', ''));
                $cardName   = trim($request->request->get('card_name', ''));

                // Nettoyage du numéro (retirer les espaces)
                $cardClean = preg_replace('/\s+/', '', $cardNumber);

                if (empty($cardClean) || strlen($cardClean) < 13 || strlen($cardClean) > 19 || !ctype_digit($cardClean)) {
                    $error = 'Numéro de carte invalide.';
                } elseif (empty($cardExpiry) || !preg_match('/^\d{2}\/\d{2}$/', $cardExpiry)) {
                    $error = 'Date d\'expiration invalide (format MM/AA).';
                } elseif (empty($cardName)) {
                    $error = 'Le nom sur la carte est obligatoire.';
                } else {
                    // Déterminer la marque
                    $first = substr($cardClean, 0, 1);
                    $brand = 'Carte';
                    if ($first === '4') { $brand = 'Visa'; }
                    elseif ($first === '5') { $brand = 'Mastercard'; }
                    elseif ($first === '3') { $brand = 'Amex'; }

                    $cards = $user->getWalletCards();
                    $isDefault = empty($cards); // Première carte = par défaut
                    $cards[] = [
                        'id'        => uniqid('card_'),
                        'last4'     => substr($cardClean, -4),
                        'brand'     => $brand,
                        'expiry'    => $cardExpiry,
                        'name'      => $cardName,
                        'isDefault' => $isDefault,
                    ];
                    $user->setWalletCards($cards);
                    $em->flush();
                    $success = 'Carte ' . $brand . ' •••• ' . substr($cardClean, -4) . ' ajoutée.';
                }
            } elseif ($action === 'remove_card') {
                $cardId = $request->request->get('card_id', '');
                $cards = $user->getWalletCards();
                $cards = array_values(array_filter($cards, fn($c) => ($c['id'] ?? '') !== $cardId));
                // Si la carte supprimée était par défaut, mettre la première restante par défaut
                $hasDefault = false;
                foreach ($cards as $c) { if ($c['isDefault'] ?? false) { $hasDefault = true; break; } }
                if (!$hasDefault && !empty($cards)) { $cards[0]['isDefault'] = true; }
                $user->setWalletCards($cards);
                $em->flush();
                $success = 'Carte supprimée.';
            } elseif ($action === 'set_default_card') {
                $cardId = $request->request->get('card_id', '');
                $cards = $user->getWalletCards();
                foreach ($cards as &$c) {
                    $c['isDefault'] = (($c['id'] ?? '') === $cardId);
                }
                unset($c);
                $user->setWalletCards($cards);
                $em->flush();
                $success = 'Carte par défaut mise à jour.';
            }
        }

        return $this->render('profil.html.twig', [
            'user'    => $user,
            'error'   => $error,
            'success' => $success,
        ]);
    }
}
