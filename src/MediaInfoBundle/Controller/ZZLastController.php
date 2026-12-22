<?php

namespace MediaInfoBundle\Controller;

use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Symfony\Component\Routing\RouterInterface;

class ZZLastController extends AbstractController
{
    // An empty url is accepted in the routes of this class, else the router redirects first
    // the URLs with a trailing slash (/MediaInfo/) to the URL without it
    #[Route('/MediaInfo/{url}', name: 'mi_locale_redirect', requirements: ['url' => '.*'], defaults: ['url' => null])]
    #[Route('/MediaInfo/')]
    public function localeRedirectAction(Request $request)
    {
        $pathInfo = $request->getPathInfo();
        $requestUri = $request->getRequestUri();

        // Add locale in the url
        $url = str_replace($pathInfo, '/'.$request->getLocale().$pathInfo, $requestUri);

        // Remove trailing slash on /MediaInfo/ request to avoid double redirect
        if ('/MediaInfo/' == substr($url, -11)) {
            $url = rtrim($url, '/');
        }

        return $this->redirect($url, 302);
    }

    #[Route('/{_locale}/MediaInfo/{url}', name: 'mi_unknown', requirements: ['url' => '.*'], defaults: ['url' => null])]
    #[Route('/{_locale}/MediaInfo/')]
    public function unknownLocaleRedirectAction(Request $request, RouterInterface $router)
    {
        // Throw a 404 error if locale exists in conf (keep 302 to MI home for now)
        if (in_array($request->attributes->get('_locale'), explode('|', $this->getParameter('app.locales')))) {
            // Closest existing page above the unknown one (/en/MediaInfo/Download/nothing: /en/MediaInfo/Download)
            $page = $request->attributes->get('url') ? $this->closestPage($request, $router) : null;
            if (null !== $page) {
                return $this->redirect($page, 302);
            }

            return $this->redirectToRoute('mi_home', array('_locale' => $request->getLocale()), 302);
            // throw $this->createNotFoundException('The page does not exist');
        }

        // Or redirect unknown locale to the default one
        $pathInfo = $request->getPathInfo();
        $requestUri = $request->getRequestUri();

        // Replace unknown locale by default one in the url
        $pathInfoRedir = preg_replace(
            '/^\/'.$request->attributes->get('_locale').'\//',
            '/'.$this->getParameter('kernel.default_locale').'/',
            $pathInfo
        );
        $url = str_replace($pathInfo, $pathInfoRedir, $requestUri);

        // Remove trailing slash on /MediaInfo/ request to avoid double redirect
        if ('/MediaInfo/' == substr($url, -11)) {
            $url = rtrim($url, '/');
        }

        return $this->redirect($url, 301);
    }

    #[Route('/MI/{url}', name: 'old_mi_redirect', requirements: ['url' => '.*'], defaults: ['url' => null])]
    #[Route('/MI/')]
    public function oldMIUrlAction(Request $request)
    {
        $pathInfo = $request->getPathInfo();
        $requestUri = $request->getRequestUri();

        // Add locale in the url
        $url = str_replace($pathInfo, '/'.$request->getLocale().$pathInfo, $requestUri);

        // Replace MI by MediaInfo
        $url = str_replace('/MI', '/MediaInfo', $url);

        // Remove trailing slash on /MediaInfo/ request to avoid double redirect
        if ('/MediaInfo/' == substr($url, -11)) {
            $url = rtrim($url, '/');
        }

        return $this->redirect($url, 302);
    }

    #[Route(
        '/{_locale}/MI/{url}',
        name: 'old_mi_locale_redirect',
        requirements: ['_locale' => '%app.locales%', 'url' => '.*'],
        defaults: ['url' => null],
    )]
    #[Route('{_locale}/MI/', requirements: ['_locale' => '%app.locales%'])]
    public function oldMIUrlLocaleAction(Request $request)
    {
        $requestUri = $request->getRequestUri();

        // Replace MI by MediaInfo
        $url = str_replace('/MI', '/MediaInfo', $requestUri);

        // Remove trailing slash on /MediaInfo/ request to avoid double redirect
        if ('/MediaInfo/' == substr($url, -11)) {
            $url = rtrim($url, '/');
        }

        return $this->redirect($url, 302);
    }

    #[Route('/{url}', name: 'remove_trailing_slash', requirements: ['url' => '.*\/$'], methods: ['GET'])]
    public function removeTrailingSlashAction(Request $request)
    {
        $pathInfo = $request->getPathInfo();
        $requestUri = $request->getRequestUri();

        $url = str_replace($pathInfo, trim($pathInfo, ' /'), $requestUri);

        if (preg_match('/^[a-zA-Z0-9\/-]+$/', $url)) {
            return $this->redirect('/'.$url, 301);
        } else {
            throw new NotFoundHttpException();
        }
    }

    #[Route('/{url}', name: 'last_chance', requirements: ['url' => '.+'], methods: ['GET'])]
    public function lastChanceAction(Request $request, RouterInterface $router)
    {
        // Closest existing page above the unknown one (/LeaveSD/nothing: /LeaveSD)
        $page = $this->closestPage($request, $router);
        if (null !== $page) {
            return $this->redirect($page, 302);
        }

        return $this->redirectToRoute('mi_home', array('_locale' => $request->getLocale()), 302);
    }

    /**
     * Closest existing page above the requested one, which is unknown.
     *
     * @return string|null URL of the page, null when there is no page above
     */
    private function closestPage(Request $request, RouterInterface $router): ?string
    {
        $path = rtrim($request->getPathInfo(), '/');
        while (($pos = strrpos($path, '/')) > 0) {
            $path = substr($path, 0, $pos);
            // Not a URL of another website (//example.org/page)
            if (str_starts_with($path, '//')) {
                break;
            }

            try {
                $route = $router->match($path);
            } catch (RoutingExceptionInterface $e) {
                continue;
            }

            // The routes of this class accept everything: they are not pages
            if (!str_starts_with((string) ($route['_controller'] ?? ''), self::class.'::')) {
                return $request->getBaseUrl().$path;
            }
        }

        return null;
    }
}
