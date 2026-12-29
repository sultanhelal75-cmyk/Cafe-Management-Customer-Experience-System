# Dependencies and reference documentation

`composer.json` and `composer.lock` are unchanged from v0.1.0. No additional runtime packages were installed for the twenty cafe features.

| Component | Purpose | License/source |
| --- | --- | --- |
| Laravel framework/application skeleton | MVC, Eloquent, validation, transactions/locks, auth, hashing, sessions, CSRF, notifications | MIT; https://github.com/laravel/framework and https://github.com/laravel/laravel |
| Bootstrap 5.3.8, local assets | Forms, responsive layout/navigation, pagination | MIT; license in `public/vendor/bootstrap`; https://getbootstrap.com/ |
| PHPUnit 11 | Automated tests, development only | BSD-3-Clause; https://phpunit.de/ |
| Mockery | Test doubles, development only | BSD-3-Clause; https://github.com/mockery/mockery |
| Faker | Disposable test data, development only | MIT; https://fakerphp.org/ |
| Laravel Pint | PHP formatting, development only | MIT; https://laravel.com/docs/12.x/pint |
| Collision | CLI/test error display, development only | MIT; https://github.com/nunomaduro/collision |

Transitive package versions/licenses are recorded in `composer.lock` and installed package files under `vendor` after Composer installation. Bootstrap is bundled with its license. Framework primitives support the project; no cafe workflow, coupon, ordering, QR or auth starter-kit package implements an assessed module on the team's behalf.

## Application code

`Money`, `PricingService`, `OrderService`, and the bounded `QrCode` encoder are application source. QR uses byte-mode version 5-L with fixed mask 0, a 106-byte input limit and Reed–Solomon correction. It is intentionally narrower than a general-purpose QR library. There is no external QR endpoint, online payment API, recommendation API or AI/ML service in the running app.

Official reference documentation used for framework behavior includes:

- https://laravel.com/docs/12.x/authentication
- https://laravel.com/docs/12.x/verification
- https://laravel.com/docs/12.x/passwords
- https://laravel.com/docs/12.x/middleware
- https://laravel.com/docs/12.x/queries#pessimistic-locking
- https://laravel.com/docs/12.x/database#database-transactions

The design follows the provided class model and course outline. A tutorial project was not imported as a cafe module.

## Verification tools, not application dependencies

PHP/PHPUnit ran the application tests. MySQL 8.4.13 ran database integration checks. Python scripts orchestrated isolated test servers, Playwright/Chrome browser checks and an independent ZXing-C++ QR decode; Node checked JavaScript syntax. Those external verification runtimes/scripts are not shipped and are not a Python or Node backend. Users need PHP, Composer and MySQL to run the app, not those QA tools.
