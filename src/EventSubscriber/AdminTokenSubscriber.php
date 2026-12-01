<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Protection grossière du back-office par le token ADMIN_TOKEN.
 *
 * TODO (sécurité PFE) : solution de convenance pour le sprint — à remplacer
 * avant mise en production par une authentification symfony/security
 * (identifiants, rôles, CSRF). Ne pas considérer ceci comme une vraie sécurité.
 *
 * Deux modes d'accès :
 *  - en-tête HTTP : X-Admin-Token: <valeur>
 *  - paramètre URL : ?token=<valeur> (pratique depuis un navigateur)
 *
 * Comportement :
 *  - ADMIN_TOKEN vide ou non défini → 403 sur tout /admin (sûr par défaut) ;
 *  - token valide → mémorisé en session pour que la navigation reste ouverte.
 */
final class AdminTokenSubscriber implements EventSubscriberInterface
{
    private const SESSION_KEY = '_admin_token';

    public function __construct(
        private readonly string $adminToken,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Priorité 64 : après le SessionListener (128) pour pouvoir lire/écrire
            // la session, avant le RouterListener (32) pour refuser sans router.
            KernelEvents::REQUEST => ['onKernelRequest', 64],
            // Réécrit l'en-tête X-Admin-Token dans la réponse pour faciliter le debug
            KernelEvents::RESPONSE => ['onKernelResponse', -256],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$this->isAdminPath($request->getPathInfo())) {
            return;
        }

        // Sûr par défaut : sans token configuré, l'admin est fermé
        if ('' === $this->adminToken) {
            $event->setResponse($this->deniedResponse('Token admin non configuré (ADMIN_TOKEN vide).'));
            $event->stopPropagation();

            return;
        }

        $provided = $request->headers->get('X-Admin-Token') ?? (string) $request->query->get('token', '');
        $sessionToken = (string) ($request->getSession()?->get(self::SESSION_KEY) ?? '');

        $isValid = hash_equals($this->adminToken, $provided)
            || hash_equals($this->adminToken, $sessionToken);

        if (!$isValid) {
            $event->setResponse($this->deniedResponse('Token admin invalide ou manquant.'));
            $event->stopPropagation();

            return;
        }

        // Mémorise le token en session : la navigation (clics EasyAdmin) reste ouverte
        $request->getSession()?->set(self::SESSION_KEY, $this->adminToken);
    }

    /**
     * Indique si le chemin demandé appartient au back-office.
     */
    private function isAdminPath(string $path): bool
    {
        return '/admin' === $path || str_starts_with($path, '/admin/');
    }

    private function deniedResponse(string $message): Response
    {
        $body = <<<HTML
            <!DOCTYPE html>
            <html lang="fr">
            <head><meta charset="UTF-8"><title>403 — Accès refusé</title></head>
            <body style="font-family: sans-serif; margin: 4rem;">
                <h1>403 — Accès refusé</h1>
                <p>{$message}</p>
                <p>Utilisez <code>?token=...</code> ou l'en-tête <code>X-Admin-Token</code>.</p>
                <p><em>TODO sécurité : remplacer par une vraie authentification.</em></p>
            </body>
            </html>
            HTML;

        return new Response($body, 403, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Renseigne l'en-tête X-Admin-Token dans la réponse si l'accès était
     * autorisé uniquement via le paramètre ?token= — pratique pour le debug.
     */
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$this->isAdminPath($request->getPathInfo())) {
            return;
        }

        $token = (string) $request->query->get('token', '');
        if ('' !== $token && hash_equals($this->adminToken, $token)) {
            $event->getResponse()->headers->set('X-Admin-Token', 'validé via ?token=');
        }
    }
}
