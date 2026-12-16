<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Model\UserRepository;

final class AuthController extends Controller
{
    public function loginForm(): Response
    {
        if (is_array(Session::get('user'))) {
            return $this->rediriger('accueil');
        }

        return $this->afficher('auth/login.html.twig', ['old' => []]);
    }

    public function login(): Response
    {

        $email = trim((string) ($this->requete->post('email') ?? ''));
        $motDePasse = (string) ($this->requete->post('password') ?? '');

        $repo = new UserRepository();
        $user = $repo->parEmail($email);

        if ($user === null || !password_verify($motDePasse, (string) $user['password_hash'])) {
            $this->flash('danger', 'Adresse e-mail ou mot de passe incorrect.');

            return $this->afficher('auth/login.html.twig', [
                'old' => ['email' => $email],
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        Session::set('user', [
            'id'    => (int) $user['id'],
            'nom'   => (string) $user['nom'],
            'email' => (string) $user['email'],
            'role'  => (string) $user['role'],
        ]);

        $this->flash('success', 'Connexion réussie.');

        return $this->rediriger('accueil');
    }

    public function registerForm(): Response
    {
        if (is_array(Session::get('user'))) {
            return $this->rediriger('accueil');
        }
        return $this->afficher('auth/register.html.twig', ['old' => []]);
    }

    public function register(): Response
    {
        $nom = trim((string) ($this->requete->post('nom') ?? ''));
        $email = trim((string) ($this->requete->post('email') ?? ''));
        $motDePasse = (string) ($this->requete->post('password') ?? '');
        $confirmation = (string) ($this->requete->post('password_confirmation') ?? '');

        $erreurs = [];
        if ($nom === '' || mb_strlen($nom) > 100) {
            $erreurs[] = 'Le nom complet est obligatoire (100 caractères max).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $erreurs[] = 'Veuillez saisir une adresse e-mail valide.';
        }
        if (mb_strlen($motDePasse) < 8) {
            $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($motDePasse !== $confirmation) {
            $erreurs[] = 'La confirmation du mot de passe ne correspond pas.';
        }

        $repo = new UserRepository();
        if ($erreurs === [] && $repo->emailExiste($email)) {
            $erreurs[] = 'Un compte existe déjà avec cette adresse e-mail.';
        }

        if ($erreurs !== []) {
            foreach ($erreurs as $erreur) {
                $this->flash('danger', $erreur);
            }

            return $this->afficher('auth/register.html.twig', [
                'old' => ['nom' => $nom, 'email' => $email],
            ]);
        }

        $userId = $repo->creer($nom, $email, $motDePasse);

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        Session::set('user', [
            'id'    => $userId,
            'nom'   => $nom,
            'email' => mb_strtolower($email),
            'role'  => 'student',
        ]);

        $this->flash('success', 'Votre compte a bien été créé.');

        return $this->rediriger('accueil');
    }

    public function logout(): Response
    {
        Session::set('user', null);
        $this->flash('success', 'Vous êtes déconnecté.');

        return $this->rediriger('accueil');
    }
}
?>