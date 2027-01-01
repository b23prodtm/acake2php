<?php
/**
 * Routes configuration
 *
 * In this file, you set up routes to your controllers and their actions.
 * Routes are very important mechanism that allows you to freely connect
 * different URLs to chosen controllers and their actions (functions).
 *
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Routing\RouteBuilder;
use Cake\Routing\Router;
use Cake\Routing\Route\DashedRoute;

/*
 * The default class to use for all routes
 *
 * The following route classes are supplied with CakePHP and are appropriate
 * to set as the default:
 *
 * - Route
 * - InflectedRoute
 * - DashedRoute
 *
 * If no call is made to `Router::defaultRouteClass()`, the class used is
 * `Route` (`Cake\Routing\Route\Route`)
 *
 * Note that `Route` does not do any inflections on URLs which will result in
 * inconsistently cased URLs when used with `:plugin`, `:controller` and
 * `:action` markers.
 *
 * Cache: Routes are cached to improve performance, check the RoutingMiddleware
 * constructor in your `src/Application.php` file to change this behavior.
 *
 */
Router::defaultRouteClass(DashedRoute::class);

Router::scope('/', function (RouteBuilder $routes) {
    // Register scoped middleware for in scopes.
    $routes->registerMiddleware('csrf', new CsrfProtectionMiddleware([
        'httpOnly' => true,
    ]));

    /*
     * Apply a middleware to the current route scope.
     * Requires middleware to be registered through `Application::routes()` with `registerMiddleware()`
     */
    $routes->applyMiddleware('csrf');

    /*
     * Here, we are connecting '/' (base path) to a controller called 'Pages',
     * its action called 'display', and we pass a param to select the view file
     * to use (in this case, src/Template/Pages/home.ctp)...
     */
    $routes->connect('/', ['controller' => 'Pages', 'action' => 'display', 'home']);

    /*
     * ...and connect the rest of 'Pages' controller's URLs.
     */
    // /pages/display/<page> must not capture 'display' as the template
    // path: display() renders implode('/', $path), so the wildcard
    // below alone turned /pages/display/home into the missing
    // Template/Pages/display/home.ctp. Keep /pages/<page> working too.
    $routes->connect('/pages/display/*', ['controller' => 'Pages', 'action' => 'display']);
    $routes->connect('/pages/*', ['controller' => 'Pages', 'action' => 'display']);

    // Administrator login (#65): historical URL, CakePHP controller,
    // CSRF middleware above, server-side captcha and session.
    $routes->connect('/admin', ['controller' => 'Admin', 'action' => 'index']);
    $routes->connect('/admin/index.php', ['controller' => 'Admin', 'action' => 'index']);
    $routes->connect('/admin/captcha', ['controller' => 'Admin', 'action' => 'captcha']);
    $routes->connect('/admin/logout', ['controller' => 'Admin', 'action' => 'logout']);

    $routes->connect('/shop', ['controller' => 'Pages', 'action' => 'display', 'shop']);
    $routes->connect('/posts', ['controller' => 'Posts', 'action' => 'index']);
    $routes->connect('/posts/:slug', ['controller' => 'Posts', 'action' => 'view'], ['pass' => ['slug']]);
    $routes->connect('/guestbook', ['controller' => 'Guestbook', 'action' => 'index']);
    $routes->connect('/admin/posts', ['prefix' => 'Admin', 'controller' => 'Posts', 'action' => 'index']);
    $routes->connect('/admin/posts/add', ['prefix' => 'Admin', 'controller' => 'Posts', 'action' => 'add']);
    $routes->connect('/admin/posts/:id/edit', ['prefix' => 'Admin', 'controller' => 'Posts', 'action' => 'edit'], ['pass' => ['id'], 'id' => '\d+']);
    $routes->connect('/admin/posts/:id/delete', ['prefix' => 'Admin', 'controller' => 'Posts', 'action' => 'delete'], ['pass' => ['id'], 'id' => '\d+']);
    $routes->connect('/admin/guestbook', ['prefix' => 'Admin', 'controller' => 'Guestbook', 'action' => 'index']);
    $routes->connect('/admin/guestbook/:id/hide', ['prefix' => 'Admin', 'controller' => 'Guestbook', 'action' => 'hide'], ['pass' => ['id'], 'id' => '\d+']);
    $routes->connect('/admin/guestbook/:id/delete', ['prefix' => 'Admin', 'controller' => 'Guestbook', 'action' => 'delete'], ['pass' => ['id'], 'id' => '\d+']);

    /*
     * Connect catchall routes for all controllers.
     *
     * Using the argument `DashedRoute`, the `fallbacks` method is a shortcut for
     *
     * ```
     * $routes->connect('/:controller', ['action' => 'index'], ['routeClass' => 'DashedRoute']);
     * $routes->connect('/:controller/:action/*', [], ['routeClass' => 'DashedRoute']);
     * ```
     *
     * Any route class can be used with this method, such as:
     * - DashedRoute
     * - InflectedRoute
     * - Route
     * - Or your own route class
     *
     * You can remove these routes once you've connected the
     * routes you want in your application.
     */
    $routes->fallbacks(DashedRoute::class);
});

/*
 * If you need a different set of middleware or none at all,
 * open new scope and define routes there.
 *
 * ```
 * Router::scope('/api', function (RouteBuilder $routes) {
 *     // No $routes->applyMiddleware() here.
 *     // Connect API actions here.
 * });
 * ```
 */
