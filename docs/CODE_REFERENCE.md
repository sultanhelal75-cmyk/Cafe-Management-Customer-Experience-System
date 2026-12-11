# Complete application code reference — v0.2.0

Latest custom application code, tests, configuration and migrations from this source tree. Individual source files are executable; this document is a reading copy. No private `.env`, credentials, vendor dependencies or compiled files are included. Bootstrap remains in its licensed distribution files.

## .env.example

````text
APP_NAME="Crema & Co."
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12
LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=debug
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crema_cafe
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=database
MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@crema.test"
MAIL_FROM_NAME="${APP_NAME}"
````

## app/Console/Commands/CreateCafeUser.php

````php
<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\PasswordRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CreateCafeUser extends Command
{
    protected $signature = 'cafe:create-user {--role= : admin or staff}';

    protected $description = 'Create a trusted admin or staff account interactively';

    public function handle(): int
    {
        $role = $this->option('role') ?: $this->choice('Account role', ['admin', 'staff'], 1);
        $name = $this->ask('Full name');
        $email = Str::lower(trim((string) $this->ask('Email address')));
        $password = $this->secret('Password (8+ characters, including a letter and a number)');
        $confirmation = $this->secret('Confirm password');
        $validator = Validator::make([
            'role' => $role, 'name' => $name, 'email' => $email,
            'password' => $password, 'password_confirmation' => $confirmation,
        ], [
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF])],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => PasswordRules::rules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = $role;
        $user->save();
        $user->sendEmailVerificationNotification();
        $this->info(ucfirst($role).' account created. Verify the email address after logging in.');

        return self::SUCCESS;
    }
}
````

## app/Console/Commands/SeedCafeDemo.php

````php
<?php

namespace App\Console\Commands;

use App\Models\AddOn;
use App\Models\Combo;
use App\Models\Coupon;
use App\Models\DigitalMenu;
use App\Models\HappyHour;
use App\Models\MenuItem;
use App\Models\Promotion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedCafeDemo extends Command
{
    protected $signature = 'cafe:demo';

    protected $description = 'Add illustrative cafe menu data to an empty catalog; never overwrite existing items';

    public function handle(): int
    {
        if (MenuItem::exists() || AddOn::exists() || Promotion::exists()) {
            $this->error('Catalog or promotions already exist. Demo seed stopped to preserve your work.');

            return self::FAILURE;
        }
        DB::transaction(function () {
            $menu = DigitalMenu::current();
            $rows = [];
            foreach ([['Americano', 'Hot Drinks', '180.00', 'A clean, balanced espresso classic.'], ['Cafe Latte', 'Hot Drinks', '250.00', 'Espresso softened with silky steamed milk.'], ['Iced Dark Mocha', 'Cold Drinks', '290.00', 'Dark chocolate, espresso and chilled milk.'], ['Strawberry Blush', 'Cold Drinks', '260.00', 'Real strawberries and fresh mint.'], ['Chocolate Brownie', 'Desserts', '140.00', 'A rich, fudgy favourite.'], ['Classic Cheesecake', 'Desserts', '310.00', 'Smooth, creamy and quietly indulgent.']] as [$name,$category,$price,$description]) {
                $rows[$name] = MenuItem::create(['digital_menu_id' => $menu->id, 'kind' => 'regular', 'name' => $name, 'category' => $category, 'description' => $description, 'price' => $price, 'vat_rate' => '5.00', 'is_available' => true]);
            }
            $shot = AddOn::create(['name' => 'Extra espresso shot', 'extra_price' => '60.00', 'is_available' => true]);
            $caramel = AddOn::create(['name' => 'Caramel syrup', 'extra_price' => '35.00', 'is_available' => true]);
            foreach (['Americano', 'Cafe Latte', 'Iced Dark Mocha'] as $name) {
                $rows[$name]->addOns()->sync([$shot->id, $caramel->id]);
                $rows[$name]->pairings()->sync([$rows['Chocolate Brownie']->id, $rows['Classic Cheesecake']->id]);
            }
            $combo = Combo::create(['digital_menu_id' => $menu->id, 'name' => 'Latte & Brownie Moment', 'category' => 'Combos', 'description' => 'Your coffee break, with a fudgy side.', 'price' => '360.00', 'vat_rate' => '5.00', 'is_available' => true]);
            $combo->components()->sync([$rows['Cafe Latte']->id, $rows['Chocolate Brownie']->id]);
            Coupon::create(['name' => 'Welcome 10', 'code' => 'WELCOME10', 'discount_percent' => '10.00', 'minimum_spend' => '300.00', 'usage_limit' => 100, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(30), 'is_enabled' => true]);
            HappyHour::create(['name' => 'Sample happy hour', 'discount_percent' => '15.00', 'minimum_spend' => '300.00', 'starts_at' => now()->startOfDay()->addHours(15), 'ends_at' => now()->startOfDay()->addHours(18), 'is_enabled' => false]);
        });
        $this->info('Demo menu created. Prices and 5% VAT are illustrative; replace them with your approved prices/rates. WELCOME10 is enabled; the sample happy hour is disabled.');

        return self::SUCCESS;
    }
}
````

## app/Http/Controllers/Admin/AddOnController.php

````php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AddOn;
use Illuminate\Http\Request;

class AddOnController extends Controller
{
    public function index()
    {
        return view('admin.addons.index', ['addons' => AddOn::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        AddOn::create($this->data($r));

        return back()->with('status', 'Add-on created. Assign it to drinks using the menu editor.');
    }

    public function update(Request $r, AddOn $addOn)
    {
        $addOn->update($this->data($r));

        return back()->with('status', 'Add-on updated.');
    }

    private function data(Request $r): array
    {
        return $r->validate(['name' => ['required', 'string', 'max:80'], 'extra_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:2000'], 'is_available' => ['required', 'boolean']]);
    }
}
````

## app/Http/Controllers/Admin/MenuItemController.php

````php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuItemRequest;
use App\Models\AddOn;
use App\Models\Combo;
use App\Models\DigitalMenu;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuItemController extends Controller
{
    public function index()
    {
        return view('admin.menu.index', ['items' => MenuItem::with('components')->orderBy('category')->orderBy('name')->get()]);
    }

    public function create(Request $r)
    {
        return $this->form(new MenuItem(['kind' => $r->query('kind') === 'combo' ? 'combo' : 'regular', 'is_available' => true, 'vat_rate' => '0.00']));
    }

    public function edit(MenuItem $menuItem)
    {
        return $this->form($menuItem->load(['components', 'addOns', 'pairings']));
    }

    private function form(MenuItem $item)
    {
        return view('admin.menu.form', ['item' => $item, 'components' => MenuItem::where('kind', 'regular')->orderBy('name')->get(), 'addons' => AddOn::orderBy('name')->get(), 'desserts' => MenuItem::where('category', 'Desserts')->where('id', '!=', $item->id ?? 0)->get()]);
    }

    public function store(MenuItemRequest $r)
    {
        DB::transaction(function () use ($r) {
            $item = $r->input('kind') === 'combo' ? new Combo : new MenuItem;
            $this->persist($item, $r);
        });

        return redirect()->route('admin.menu.index')->with('status', 'Menu item created.');
    }

    public function update(MenuItemRequest $r, MenuItem $menuItem)
    {
        DB::transaction(function () use ($r, $menuItem) {
            $item = MenuItem::lockForUpdate()->findOrFail($menuItem->id);
            $this->persist($item, $r);
        });

        return redirect()->route('admin.menu.index')->with('status', 'Menu item updated. Existing orders retain their recorded prices.');
    }

    private function persist(MenuItem $item, MenuItemRequest $r): void
    {
        $item->fill($r->safe()->only(['kind', 'name', 'category', 'description', 'price', 'vat_rate', 'is_available']));
        $item->digital_menu_id = DigitalMenu::current()->id;
        $item->save();
        $item->components()->sync($r->input('component_ids', []));
        $item->addOns()->sync($r->input('addon_ids', []));
        $item->pairings()->sync(array_diff($r->input('pairing_ids', []), [$item->id]));
    }

    public function availability(Request $r, MenuItem $menuItem)
    {
        $data = $r->validate(['is_available' => ['required', 'boolean']]);
        $menuItem->setAvailability((bool) $data['is_available']);

        return back()->with('status', 'Availability updated. Open menus refresh within 5 seconds.');
    }

    public function settings()
    {
        return view('admin.menu.settings', ['menu' => DigitalMenu::current()]);
    }

    public function saveSettings(Request $r)
    {
        DigitalMenu::current()->update($r->validate(['name' => ['required', 'string', 'max:100'], 'tagline' => ['required', 'string', 'max:150']]));

        return back()->with('status', 'Brand settings updated.');
    }
}
````

## app/Http/Controllers/Admin/PromotionController.php

````php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PromotionRequest;
use App\Models\Coupon;
use App\Models\HappyHour;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromotionController extends Controller
{
    public function index()
    {
        return view('admin.promotions.index', ['promotions' => Promotion::orderByDesc('starts_at')->get()]);
    }

    public function create(Request $r)
    {
        return view('admin.promotions.form', ['promotion' => new Promotion(['kind' => $r->query('kind') === 'happy_hour' ? 'happy_hour' : 'coupon', 'is_enabled' => true, 'minimum_spend' => '0.00'])]);
    }

    public function edit(Promotion $promotion)
    {
        return view('admin.promotions.form', compact('promotion'));
    }

    public function store(PromotionRequest $r)
    {
        $class = $r->input('kind') === 'coupon' ? Coupon::class : HappyHour::class;
        $class::create($r->validated());

        return redirect()->route('admin.promotions.index')->with('status', 'Promotion created. Happy hours apply automatically inside their time window.');
    }

    public function update(PromotionRequest $r, Promotion $promotion)
    {
        DB::transaction(function () use ($r, $promotion) {
            $p = Promotion::lockForUpdate()->findOrFail($promotion->id);
            if ($p->kind === 'coupon' && $r->integer('usage_limit') < $p->times_used) {
                throw ValidationException::withMessages(['usage_limit' => 'The usage limit cannot be below the number already reserved/used.']);
            }$p->update($r->validated());
        });

        return redirect()->route('admin.promotions.index')->with('status', 'Promotion updated.');
    }
}
````

## app/Http/Controllers/Auth/EmailVerificationController.php

````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('dashboard')->with('status', 'Email verified. Welcome to Crema & Co.');
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }
        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent.');
    }
}
````

## app/Http/Controllers/Auth/LoginController.php

````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        // Always use a known local route, regardless of a previously requested URL.
        return redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }
}
````

## app/Http/Controllers/Auth/PasswordResetController.php

````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\PasswordResetRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        if (is_string($request->email)) {
            $request->merge(['email' => Str::lower(trim($request->email))]);
        }
        $request->validate(['email' => ['required', 'string', 'email', 'max:254']]);
        Password::sendResetLink($request->only('email'));

        // Use the same message for registered and unregistered addresses.
        return back()->with('status', 'If an account exists for that email, a reset link will be sent. Check your inbox or try again later.');
    }

    public function edit(Request $request, string $token): View
    {
        $request->validate(['email' => ['nullable', 'string', 'email', 'max:254']]);

        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email', '')]);
    }

    public function update(PasswordResetRequest $request): RedirectResponse
    {
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->password = $password;
                    $user->remember_token = Str::random(60);
                    $user->save();
                    if (config('session.driver') === 'database') {
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                    }
                });
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'This reset link is invalid or expired. Please request a new one.']);
        }

        return redirect()->route('login')->with('status', 'Password reset. Please log in with your new password.');
    }
}
````

## app/Http/Controllers/Auth/RegisterController.php

````php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'phone', 'password']));
        $user->role = User::ROLE_CUSTOMER;
        $user->save();
        Auth::login($user);
        $request->session()->regenerate();
        event(new Registered($user));

        return redirect()->route('verification.notice')->with('status', 'Account created. Please verify your email.');
    }
}
````

## app/Http/Controllers/Controller.php

````php
<?php

namespace App\Http\Controllers;

abstract class Controller
{
    //
}
````

## app/Http/Controllers/DashboardController.php

````php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->dashboardRoute());
    }

    public function admin(): View
    {
        return view('dashboards.admin');
    }

    public function staff(): View
    {
        return view('dashboards.staff');
    }

    public function customer(): View
    {
        return view('dashboards.customer');
    }
}
````

## app/Http/Controllers/HomeController.php

````php
<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home');
    }
}
````

## app/Http/Controllers/MenuController.php

````php
<?php

namespace App\Http\Controllers;

use App\Models\DigitalMenu;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    private function catalog(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:80'], 'category' => ['nullable', Rule::in(MenuItem::CATEGORIES)]]);

        return MenuItem::with(['components', 'addOns'])->whereNotNull('digital_menu_id')->when($data['q'] ?? null, fn ($q, $value) => $q->where('name', 'like', '%'.$value.'%'))->when($data['category'] ?? null, fn ($q, $value) => $q->where('category', $value))->orderBy('category')->orderBy('name')->get();
    }

    public function index(Request $request)
    {
        return view('menu.index', ['menu' => DigitalMenu::current(), 'items' => $this->catalog($request), 'categories' => MenuItem::CATEGORIES]);
    }

    public function live(Request $request)
    {
        return response()->json(['html' => view('menu._cards', ['items' => $this->catalog($request)])->render(), 'checked_at' => now()->format('H:i:s')]);
    }

    public function show(MenuItem $menuItem)
    {
        abort_unless($menuItem->digital_menu_id, 404);
        $menuItem->load(['components', 'addOns']);

        return view('menu.show', ['item' => $menuItem, 'pairings' => $menuItem->suggestPairing()]);
    }

    public function qr()
    {
        return view('menu.qr', ['menu' => DigitalMenu::current()]);
    }

    public function svg()
    {
        try {
            $svg = DigitalMenu::current()->generateQR();
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Content-Disposition' => 'attachment; filename="Crema_Co_Menu_QR.svg"']);
    }
}
````

## app/Http/Controllers/OrderController.php

````php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['status' => ['nullable', Rule::in(Order::STATUSES)]]);
        $orders = Order::with('items')->when($r->query('status'), fn ($q, $s) => $q->where('status', $s))->latest()->paginate(25)->withQueryString();

        return view('orders.index', ['orders' => $orders, 'staff' => true]);
    }

    public function mine(Request $r)
    {
        return view('orders.index', ['orders' => Order::where('customer_id', $r->user()->id)->latest()->paginate(25), 'staff' => false]);
    }

    public function create(Request $r)
    {
        return $this->form($r, new Order);
    }

    public function edit(Request $r, Order $order)
    {
        abort_unless($order->status === 'pending' && $order->payment_status === 'unpaid', 409);

        return $this->form($r, $order->load('items.addOns'));
    }

    private function form(Request $r, Order $order)
    {
        $catalog = MenuItem::with(['components', 'addOns'])->whereNotNull('digital_menu_id')->orderBy('name')->get()->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'vat_rate' => $p->vat_rate, 'available' => $p->effectiveAvailable(), 'addons' => $p->addOns->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'price' => $a->extra_price, 'available' => $a->is_available])->all()])->all();
        $staff = $r->user()->role !== 'customer';
        $lines = $order->exists ? $order->items->map(fn ($line) => ['menu_item_id' => $line->menu_item_id, 'quantity' => $line->quantity, 'note' => $line->note, 'addons' => $line->addOns->map(fn ($a) => ['add_on_id' => $a->add_on_id, 'quantity' => $a->quantity])->all()])->all() : [['menu_item_id' => $r->integer('item') ?: null, 'quantity' => 1, 'note' => '', 'addons' => []]];

        return view('orders.form', ['order' => $order, 'catalog' => $catalog, 'initialLines' => $lines, 'staff' => $staff, 'submissionKey' => $order->submission_key ?? (string) Str::uuid(), 'customers' => $staff ? User::where('role', 'customer')->orderBy('name')->get(['id', 'name', 'email']) : collect()]);
    }

    public function quote(OrderRequest $r, PricingService $pricing)
    {
        return response()->json($pricing->quote($r->validated()));
    }

    public function store(OrderRequest $r, OrderService $service)
    {
        $order = $service->create($r->validated(), $r->user());

        return redirect()->route($r->user()->role === 'customer' ? 'orders.show' : 'counter.orders.show', $order)->with('status', 'Order placed. Save the tracking link below.');
    }

    public function update(OrderRequest $r, Order $order, OrderService $service)
    {
        $service->edit($order, $r->validated(), $r->user());

        return redirect()->route('counter.orders.show', $order)->with('status', 'Order updated using current menu prices and promotions.');
    }

    public function show(Request $r, Order $order)
    {
        if ($r->user()->role === 'customer') {
            abort_unless($order->customer_id === $r->user()->id, 404);
        }

        return view('orders.show', ['order' => $order->load('items.addOns'), 'staff' => $r->user()->role !== 'customer']);
    }

    public function status(Request $r, Order $order)
    {
        $data = $r->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        $order->updateStatus($data['status'], $r->user());

        return back()->with('status', 'Order status updated.');
    }

    public function cancel(Request $r, Order $order)
    {
        $order->updateStatus('cancelled', $r->user());

        return back()->with('status', 'Pre-order cancelled.');
    }

    public function payment(Request $r, Order $order)
    {
        $data = $r->validate(['payment_method' => ['required', Rule::in(['cash', 'card', 'mobile'])], 'tendered_amount' => ['required_if:payment_method,cash', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:100000000']]);
        $order->recordPayment($data['payment_method'], $data['tendered_amount'] ?? null);

        return back()->with('status', 'Payment recorded. No external payment gateway is connected.');
    }

    public function track(string $token)
    {
        $order = Order::where('tracking_token', $token)->firstOrFail();

        return view('orders.track', ['order' => $order->load('items.addOns')]);
    }

    public function live(string $token)
    {
        $o = Order::where('tracking_token', $token)->firstOrFail();

        return response()->json(['number' => $o->number, 'status' => $o->status, 'payment_status' => $o->payment_status, 'updated_at' => $o->updated_at->format('d M H:i')]);
    }
}
````

## app/Http/Controllers/ProfileController.php

````php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email', 'phone']));
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')->with('status', 'Profile updated. Please verify your new email address.');
        }

        return back()->with('status', 'Profile updated.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->password = $request->validated('password');
        $user->remember_token = Str::random(60);
        $user->save();
        // auth.session checks the password hash and revokes other sessions.
        // Log out this session too so all devices require the new password.
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Password changed. Please log in again. Other sessions will also require your new password.');
    }
}
````

## app/Http/Middleware/EnsureRole.php

````php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless($request->user() && in_array($request->user()->role, $roles, true), 403);

        return $next($request);
    }
}
````

## app/Http/Middleware/PreventBackHistory.php

````php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreventBackHistory
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'same-origin');

        return $response;
    }
}
````

## app/Http/Requests/LoginRequest.php

````php
<?php

namespace App\Http\Requests;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:1024'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function authenticate(): void
    {
        if (RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            event(new Lockout($this));
            $seconds = RateLimiter::availableIn($this->throttleKey());
            throw ValidationException::withMessages([
                'email' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60);
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        RateLimiter::clear($this->throttleKey());
    }

    private function throttleKey(): string
    {
        return 'login:'.hash('sha256', $this->string('email')->toString().'|'.$this->ip());
    }
}
````

## app/Http/Requests/MenuItemRequest.php

````php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $item = $this->route('menuItem');
        $kind = $this->input('kind', 'regular');

        return ['kind' => ['required', Rule::in($item ? [$item->kind] : ['regular', 'combo'])],
            'name' => ['required', 'string', 'max:100'], 'category' => ['required', Rule::in($kind === 'combo' ? ['Combos'] : ['Hot Drinks', 'Cold Drinks', 'Desserts'])],
            'description' => ['nullable', 'string', 'max:1000'], 'price' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:10000'],
            'vat_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'], 'is_available' => ['required', 'boolean'],
            'component_ids' => [$kind === 'combo' ? 'required' : 'prohibited', 'array', 'min:2', 'max:8'],
            'component_ids.*' => ['integer', 'distinct', Rule::exists('menu_items', 'id')->where('kind', 'regular')],
            'addon_ids' => [$kind === 'combo' ? 'prohibited' : 'sometimes', 'array', 'max:20'], 'addon_ids.*' => ['integer', 'distinct', 'exists:add_ons,id'],
            'pairing_ids' => ['sometimes', 'array', 'max:8'], 'pairing_ids.*' => ['integer', 'distinct', Rule::exists('menu_items', 'id')->where('category', 'Desserts')],
        ];
    }
}
````

## app/Http/Requests/OrderRequest.php

````php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $customer = $this->user()->role === 'customer';

        return [
            'submission_key' => ['required', 'uuid'], 'order_type' => ['required', Rule::in($customer ? ['pickup'] : ['counter', 'pickup'])],
            'pickup_at' => ['required_if:order_type,pickup', 'nullable', 'date_format:Y-m-d\TH:i'],
            'customer_id' => [$customer ? 'prohibited' : 'nullable', 'integer', Rule::exists('users', 'id')->where('role', 'customer')],
            'customer_name' => [$customer ? 'prohibited' : 'nullable', 'string', 'max:100'], 'customer_phone' => [$customer ? 'prohibited' : 'nullable', 'string', 'max:25', 'regex:/^\+?[0-9 ()-]{7,25}$/'],
            'coupon_code' => ['nullable', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1', 'max:30'], 'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'], 'items.*.note' => ['nullable', 'string', 'max:300'],
            'items.*.addons' => ['sometimes', 'array', 'max:10'], 'items.*.addons.*.add_on_id' => ['required', 'integer', 'exists:add_ons,id'],
            'items.*.addons.*.quantity' => ['required', 'integer', 'min:1', 'max:5'],
            'total' => ['prohibited'], 'status' => ['prohibited'], 'payment_status' => ['prohibited'], 'created_by' => ['prohibited'],
        ];
    }
}
````

## app/Http/Requests/PasswordResetRequest.php

````php
<?php

namespace App\Http\Requests;

use App\Support\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PasswordResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => PasswordRules::rules(),
        ];
    }
}
````

## app/Http/Requests/ProfileUpdateRequest.php

````php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected $errorBag = 'profile';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users')->ignore($this->user()->id)],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^\+?[0-9 ()-]{7,25}$/'],
            'current_password' => [Rule::requiredIf($this->email !== $this->user()->email), 'nullable', 'current_password'],
            'role' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
            'password' => ['prohibited'],
        ];
    }
}
````

## app/Http/Requests/PromotionRequest.php

````php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->code)) {
            $this->merge(['code' => Str::upper(trim($this->code))]);
        }
    }

    public function rules(): array
    {
        $p = $this->route('promotion');
        $coupon = $this->input('kind') === 'coupon';

        return ['kind' => ['required', Rule::in($p ? [$p->kind] : ['coupon', 'happy_hour'])], 'name' => ['required', 'string', 'max:100'],
            'discount_percent' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:100'], 'minimum_spend' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:1000000'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'], 'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'], 'is_enabled' => ['required', 'boolean'],
            'code' => [$coupon ? 'required' : 'prohibited', 'nullable', 'string', 'regex:/^[A-Z0-9_-]{3,30}$/', Rule::unique('promotions', 'code')->ignore($p?->id)],
            'usage_limit' => [$coupon ? 'required' : 'prohibited', 'nullable', 'integer', 'min:1', 'max:1000000'], 'times_used' => ['prohibited']];
    }
}
````

## app/Http/Requests/RegisterRequest.php

````php
<?php

namespace App\Http\Requests;

use App\Support\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => Str::lower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:254', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^\+?[0-9 ()-]{7,25}$/'],
            'password' => PasswordRules::rules(),
            'role' => ['prohibited'],
            'email_verified_at' => ['prohibited'],
        ];
    }
}
````

## app/Http/Requests/UpdatePasswordRequest.php

````php
<?php

namespace App\Http\Requests;

use App\Support\PasswordRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    protected $errorBag = 'password';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => [...PasswordRules::rules(), 'different:current_password'],
        ];
    }
}
````

## app/Models/AddOn.php

````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AddOn extends Model
{
    protected $fillable = ['name', 'extra_price', 'is_available'];

    protected function casts(): array
    {
        return ['extra_price' => 'decimal:2', 'is_available' => 'boolean'];
    }

    public function updatePrice(string $price): void
    {
        $this->update(['extra_price' => $price]);
    }
}
````

## app/Models/Combo.php

````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class Combo extends MenuItem
{
    protected $table = 'menu_items';

    protected static function booted(): void
    {
        static::addGlobalScope('combo', fn (Builder $q) => $q->where('kind', 'combo'));
        static::creating(function ($item) {
            $item->kind = 'combo';
        });
    }
}
````

## app/Models/Coupon.php

````php
<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

class Coupon extends Promotion
{
    protected $table = 'promotions';

    protected static function booted(): void
    {
        static::addGlobalScope('coupon', fn (Builder $q) => $q->where('kind', 'coupon'));
        static::creating(function ($p) {
            $p->kind = 'coupon';
        });
    }

    public function validate(int $subtotal): bool
    {
        return $this->isActive() && $subtotal >= Money::minor($this->minimum_spend) && $this->times_used < $this->usage_limit;
    }
}
````

## app/Models/DigitalMenu.php

````php
<?php

namespace App\Models;

use App\Services\QrCode;
use Illuminate\Database\Eloquent\Model;

class DigitalMenu extends Model
{
    protected $fillable = ['name', 'tagline'];

    public function items()
    {
        return $this->hasMany(MenuItem::class);
    }

    public function getAvailableItems()
    {
        return $this->items()->with('components')->get()->filter(fn ($item) => $item->effectiveAvailable());
    }

    public function getQrUrlAttribute(): string
    {
        return rtrim(config('app.url'), '/').'/menu';
    }

    public function generateQR(): string
    {
        return (new QrCode)->svg($this->qr_url, $this->name);
    }

    public static function current(): self
    {
        return self::unguarded(fn () => self::firstOrCreate(['id' => 1], ['name' => 'Crema & Co.', 'tagline' => 'Sip through the Crema']));
    }
}
````

## app/Models/HappyHour.php

````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class HappyHour extends Promotion
{
    protected $table = 'promotions';

    protected static function booted(): void
    {
        static::addGlobalScope('happy_hour', fn (Builder $q) => $q->where('kind', 'happy_hour'));
        static::creating(function ($p) {
            $p->kind = 'happy_hour';
        });
    }
}
````

## app/Models/MenuItem.php

````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    public const CATEGORIES = ['Hot Drinks', 'Cold Drinks', 'Desserts', 'Combos'];

    protected $fillable = ['digital_menu_id', 'kind', 'name', 'category', 'description', 'price', 'vat_rate', 'is_available'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'vat_rate' => 'decimal:2', 'is_available' => 'boolean'];
    }

    public function menu()
    {
        return $this->belongsTo(DigitalMenu::class, 'digital_menu_id');
    }

    public function components()
    {
        return $this->belongsToMany(MenuItem::class, 'combo_menu_item', 'combo_id', 'menu_item_id');
    }

    public function addOns()
    {
        return $this->belongsToMany(AddOn::class, 'add_on_menu_item', 'menu_item_id', 'add_on_id');
    }

    public function pairings()
    {
        return $this->belongsToMany(MenuItem::class, 'menu_item_pairings', 'menu_item_id', 'dessert_id');
    }

    public function effectiveAvailable(): bool
    {
        return $this->is_available && ($this->kind !== 'combo' || ($this->components->count() >= 2 && $this->components->every(fn ($item) => $item->kind === 'regular' && $item->is_available)));
    }

    public function setAvailability(bool $available): void
    {
        $this->update(['is_available' => $available]);
    }

    public function updatePrice(string $price, string $vatRate): void
    {
        $this->update(['price' => $price, 'vat_rate' => $vatRate]);
    }

    public function suggestPairing()
    {
        return $this->pairings()->whereNotNull('digital_menu_id')->where('category', 'Desserts')->where('is_available', true)->get();
    }
}
````

## app/Models/Order.php

````php
<?php

namespace App\Models;

use App\Services\OrderService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = ['pending', 'preparing', 'ready', 'completed', 'cancelled'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['pickup_at' => 'datetime', 'paid_at' => 'datetime', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'vat_amount' => 'decimal:2', 'total' => 'decimal:2', 'tendered_amount' => 'decimal:2', 'change_amount' => 'decimal:2', 'discount_percent' => 'decimal:2'];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function promotion()
    {
        return $this->belongsTo(Promotion::class);
    }

    public function calculateTotal(): string
    {
        return Money::decimal($this->items->sum(fn ($line) => Money::minor($line->line_total)));
    }

    public function confirmOrder(array $data, User $actor): self
    {
        return app(OrderService::class)->create($data, $actor);
    }

    public function updateStatus(string $status, ?User $actor = null): self
    {
        return app(OrderService::class)->status($this, $status, $actor);
    }

    public function schedulePickup(string $at): void
    {
        app(OrderService::class)->checkPickup($at);
        $this->pickup_at = $at;
    }

    public function recordPayment(string $method, ?string $amount = null): self
    {
        return app(OrderService::class)->pay($this, $method, $amount);
    }
}
````

## app/Models/OrderAddOn.php

````php
<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;

class OrderAddOn extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2'];
    }

    public function calculateCost(): string
    {
        return Money::decimal($this->quantity * Money::minor($this->unit_price));
    }
}
````

## app/Models/OrderItem.php

````php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['combo_contents' => 'array', 'unit_price' => 'decimal:2', 'vat_rate' => 'decimal:2', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'vat_amount' => 'decimal:2', 'line_total' => 'decimal:2'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function addOns()
    {
        return $this->hasMany(OrderAddOn::class);
    }

    public function calculateLineTotal(): string
    {
        return $this->line_total;
    }
}
````

## app/Models/Promotion.php

````php
<?php

namespace App\Models;

use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = ['kind', 'name', 'discount_percent', 'starts_at', 'ends_at', 'minimum_spend', 'is_enabled', 'code', 'usage_limit'];

    protected function casts(): array
    {
        return ['discount_percent' => 'decimal:2', 'minimum_spend' => 'decimal:2', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_enabled' => 'boolean'];
    }

    public function isActive(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->is_enabled && $at->gte($this->starts_at) && $at->lt($this->ends_at);
    }

    public function calculateDiscount(int $subtotal): int
    {
        return Money::percent($subtotal, $this->discount_percent);
    }
}
````

## app/Models/User.php

````php
<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_STAFF = 'staff';

    public const ROLE_CUSTOMER = 'customer';

    // Public input must never set a role or a verification timestamp.
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin.dashboard',
            self::ROLE_STAFF => 'staff.dashboard',
            self::ROLE_CUSTOMER => 'customer.dashboard',
            default => abort(403, 'Your account has an invalid role.'),
        };
    }
}
````

## app/Providers/AppServiceProvider.php

````php
<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
    }
}
````

## app/Services/OrderService.php

````php
<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private PricingService $pricing) {}

    public function checkPickup(string $at): void
    {
        $time = CarbonImmutable::parse($at, config('app.timezone'));
        if ($time->lt(now()->addMinutes(config('cafe.pickup_min_minutes'))) || $time->gt(now()->addDays(config('cafe.pickup_max_days')))) {
            $this->invalid('pickup_at', 'Choose pickup at least 15 minutes and at most 7 days from now.');
        }
    }

    public function create(array $data, User $actor): Order
    {
        $existing = Order::where('submission_key', $data['submission_key'])->first();
        if ($existing) {
            abort_unless($existing->created_by === $actor->id, 403);

            return $existing;
        }
        try {
            return DB::transaction(function () use ($data, $actor) {
                $customer = $this->customer($data, $actor);
                if ($data['order_type'] === 'pickup') {
                    $this->checkPickup($data['pickup_at']);
                }
                if ($actor->role === 'customer' && $data['order_type'] !== 'pickup') {
                    $this->invalid('order_type', 'Customer orders must have a scheduled pickup.');
                }
                $quote = $this->pricing->quote($data, true);
                $this->reserve($quote);
                $order = Order::create(['submission_key' => $data['submission_key'], 'tracking_token' => Str::random(48), 'customer_id' => $customer?->id, 'created_by' => $actor->id, 'customer_name' => $data['customer_name'] ?? $customer?->name, 'customer_phone' => $data['customer_phone'] ?? $customer?->phone, 'order_type' => $data['order_type'], 'pickup_at' => $data['order_type'] === 'pickup' ? $data['pickup_at'] : null]);
                $order->number = 'CC-'.now()->format('ymd').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
                $this->writeQuote($order, $quote);

                return $order->fresh('items.addOns');
            }, 3);
        } catch (UniqueConstraintViolationException $e) {
            $existing = Order::where('submission_key', $data['submission_key'])->first();
            if (! $existing) {
                throw $e;
            }abort_unless($existing->created_by === $actor->id, 403);

            return $existing;
        }
    }

    public function edit(Order $given, array $data, User $actor): Order
    {
        return DB::transaction(function () use ($given, $data, $actor) {
            $order = Order::lockForUpdate()->findOrFail($given->id);
            if ($order->status !== 'pending' || $order->payment_status !== 'unpaid') {
                $this->invalid('order', 'Only pending, unpaid orders can be edited.');
            }
            $customer = $this->customer($data, $actor);
            if ($data['order_type'] === 'pickup') {
                $this->checkPickup($data['pickup_at']);
            }
            $this->releaseCoupon($order);
            $quote = $this->pricing->quote($data, true);
            $this->reserve($quote);
            $order->fill(['customer_id' => $customer?->id, 'customer_name' => $data['customer_name'] ?? $customer?->name, 'customer_phone' => $data['customer_phone'] ?? $customer?->phone, 'order_type' => $data['order_type'], 'pickup_at' => $data['order_type'] === 'pickup' ? $data['pickup_at'] : null]);
            $order->items()->delete();
            $this->writeQuote($order, $quote);

            return $order->fresh('items.addOns');
        }, 3);
    }

    public function status(Order $given, string $status, ?User $actor = null): Order
    {
        return DB::transaction(function () use ($given, $status, $actor) {
            $order = Order::lockForUpdate()->findOrFail($given->id);
            if ($actor?->role === 'customer') {
                abort_unless($status === 'cancelled' && $order->customer_id === $actor->id && $order->status === 'pending' && $order->payment_status === 'unpaid', 403);
            }
            $allowed = ['pending' => ['preparing', 'cancelled'], 'preparing' => ['ready', 'cancelled'], 'ready' => ['completed', 'cancelled'], 'completed' => [], 'cancelled' => []];
            if (! in_array($status, $allowed[$order->status] ?? [], true)) {
                $this->invalid('status', 'That status transition is not allowed.');
            }
            if ($status === 'completed' && $order->payment_status !== 'paid') {
                $this->invalid('status', 'Record payment before completing an order.');
            }
            if ($status === 'cancelled') {
                if ($order->payment_status === 'paid') {
                    $this->invalid('status', 'Paid orders cannot be cancelled; refund handling is outside this version.');
                }
                $this->releaseCoupon($order);
            }
            $order->status = $status;
            $order->save();

            return $order;
        }, 3);
    }

    public function pay(Order $given, string $method, ?string $tendered): Order
    {
        return DB::transaction(function () use ($given, $method, $tendered) {
            $order = Order::lockForUpdate()->findOrFail($given->id);
            if ($order->status === 'cancelled' || $order->payment_status === 'paid') {
                $this->invalid('payment', 'This order is cancelled or already paid.');
            }
            if (! in_array($method, ['cash', 'card', 'mobile'], true)) {
                $this->invalid('payment_method', 'Choose a valid payment method.');
            }
            $total = Money::minor($order->total);
            $amount = $method === 'cash' ? Money::minor($tendered ?? '0') : $total;
            if ($amount < $total) {
                $this->invalid('tendered_amount', 'Cash received must cover the order total.');
            }
            $order->fill(['payment_status' => 'paid', 'payment_method' => $method, 'paid_at' => now(), 'tendered_amount' => Money::decimal($amount), 'change_amount' => Money::decimal($amount - $total)])->save();

            return $order;
        }, 3);
    }

    private function customer(array $data, User $actor): ?User
    {
        if ($actor->role === 'customer') {
            return $actor;
        }
        if (empty($data['customer_id'])) {
            return null;
        }

        return User::where('role', 'customer')->findOrFail($data['customer_id']);
    }

    private function reserve(array $quote): void
    {
        if (($quote['promotion']['kind'] ?? null) === 'coupon') {
            Promotion::whereKey($quote['promotion']['id'])->increment('times_used');
        }
    }

    private function releaseCoupon(Order $order): void
    {
        if ($order->coupon_code && $order->promotion_id) {
            $p = Promotion::lockForUpdate()->find($order->promotion_id);
            if ($p && $p->times_used > 0) {
                $p->decrement('times_used');
            }
        }
    }

    private function writeQuote(Order $order, array $quote): void
    {
        $order->fill(collect($quote)->only(['subtotal', 'discount_amount', 'vat_amount', 'total'])->all());
        $order->fill(['promotion_id' => $quote['promotion']['id'] ?? null, 'promotion_name' => $quote['promotion']['name'] ?? null, 'coupon_code' => $quote['promotion']['code'] ?? null, 'discount_percent' => $quote['promotion']['percent'] ?? '0.00'])->save();
        foreach ($quote['lines'] as $line) {
            $addons = $line['addons'];
            unset($line['addons']);
            $row = $order->items()->create($line);
            $row->addOns()->createMany($addons);
        }
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
````

## app/Services/PricingService.php

````php
<?php

namespace App\Services;

use App\Models\AddOn;
use App\Models\Coupon;
use App\Models\HappyHour;
use App\Models\MenuItem;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class PricingService
{
    public function quote(array $input, bool $lock = false): array
    {
        $ids = array_column($input['items'], 'menu_item_id');
        $query = MenuItem::with(['components', 'addOns'])->whereIn('id', $ids)->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $items = $query->get()->keyBy('id');
        $componentIds = $items->flatMap(fn ($item) => $item->components->pluck('id'))->unique()->sort()->values();
        $components = MenuItem::whereIn('id', $componentIds)->orderBy('id');
        if ($lock) {
            $components->lockForUpdate();
        }$components = $components->get()->keyBy('id');
        $addonIds = collect($input['items'])->flatMap(fn ($line) => array_column($line['addons'] ?? [], 'add_on_id'))->unique()->sort();
        $addons = AddOn::whereIn('id', $addonIds)->orderBy('id');
        if ($lock) {
            $addons->lockForUpdate();
        }$addons = $addons->get()->keyBy('id');
        $lines = [];
        $subtotal = 0;
        foreach ($input['items'] as $index => $row) {
            $item = $items->get($row['menu_item_id']);
            if (! $item || ! $item->digital_menu_id || ! $item->is_available) {
                $this->invalid("items.$index.menu_item_id", 'This item is unavailable. Please refresh the menu.');
            }
            if ($item->kind === 'combo' && ($item->components->count() < 2 || $item->components->contains(fn ($part) => ! $components->get($part->id)?->is_available || $part->kind !== 'regular'))) {
                $this->invalid("items.$index.menu_item_id", 'A component of this combo is unavailable.');
            }
            $base = Money::minor($item->price);
            $extras = [];
            $seen = [];
            foreach ($row['addons'] ?? [] as $a) {
                $addon = $addons->get($a['add_on_id']);
                if (! $addon || ! $addon->is_available || ! $item->addOns->contains('id', $addon->id) || in_array($addon->id, $seen, true)) {
                    $this->invalid("items.$index.addons", 'An add-on is unavailable, duplicated, or not allowed for this item.');
                }
                $seen[] = $addon->id;
                $base += Money::minor($addon->extra_price) * $a['quantity'];
                $extras[] = ['add_on_id' => $addon->id, 'name' => $addon->name, 'quantity' => $a['quantity'], 'unit_price' => $addon->extra_price];
            }
            $amount = $base * $row['quantity'];
            $subtotal += $amount;
            $lines[] = ['menu_item_id' => $item->id, 'name' => $item->name, 'quantity' => $row['quantity'], 'unit_price' => $item->price, 'vat_rate' => $item->vat_rate, 'note' => $row['note'] ?? null, 'combo_contents' => $item->kind === 'combo' ? $item->components->pluck('name')->all() : null, 'addons' => $extras, 'minor' => $amount];
        }
        if ($subtotal > 100000000) {
            $this->invalid('items', 'An order cannot exceed BDT 1,000,000 before VAT.');
        }
        $promotion = null;
        $code = strtoupper(trim($input['coupon_code'] ?? ''));
        if ($code !== '') {
            $q = Coupon::where('code', $code);
            if ($lock) {
                $q->lockForUpdate();
            }$promotion = $q->first();
            if (! $promotion || ! $promotion->validate($subtotal)) {
                $this->invalid('coupon_code', 'This coupon is invalid, expired, exhausted, or below its minimum spend.');
            }
        } else {
            $q = HappyHour::where('is_enabled', true)->where('starts_at', '<=', now())->where('ends_at', '>', now())->orderBy('discount_percent', 'desc')->orderBy('id');
            if ($lock) {
                $q->lockForUpdate();
            }
            $promotion = $q->get()->first(fn ($p) => $subtotal >= Money::minor($p->minimum_spend));
        }
        $discount = $promotion ? $promotion->calculateDiscount($subtotal) : 0;
        // Allocate the order's discount exactly across lines before calculating VAT.
        $shares = [];
        $fractions = [];
        $allocated = 0;
        foreach ($lines as $i => $line) {
            $product = $line['minor'] * $discount;
            $shares[$i] = $subtotal ? intdiv($product, $subtotal) : 0;
            $fractions[$i] = $subtotal ? $product % $subtotal : 0;
            $allocated += $shares[$i];
        }
        arsort($fractions, SORT_NUMERIC);
        $remaining = $discount - $allocated;
        foreach (array_keys($fractions) as $i) {
            if ($remaining <= 0) {
                break;
            }$shares[$i]++;
            $remaining--;
        }
        $vat = 0;
        foreach ($lines as $i => &$line) {
            $tax = Money::percent($line['minor'] - $shares[$i], $line['vat_rate']);
            $vat += $tax;
            $line['subtotal'] = Money::decimal($line['minor']);
            $line['discount_amount'] = Money::decimal($shares[$i]);
            $line['vat_amount'] = Money::decimal($tax);
            $line['line_total'] = Money::decimal($line['minor'] - $shares[$i] + $tax);
            unset($line['minor']);
        }unset($line);

        return ['lines' => $lines, 'subtotal' => Money::decimal($subtotal), 'discount_amount' => Money::decimal($discount), 'vat_amount' => Money::decimal($vat), 'total' => Money::decimal($subtotal - $discount + $vat), 'promotion' => $promotion ? ['id' => $promotion->id, 'kind' => $promotion->kind, 'name' => $promotion->name, 'code' => $promotion->code, 'percent' => $promotion->discount_percent] : null];
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
````

## app/Services/QrCode.php

````php
<?php

namespace App\Services;

use InvalidArgumentException;

/** Small byte-mode encoder: QR version 5, error correction L, mask 0, up to 106 bytes. */
class QrCode
{
    public function matrix(string $text): array
    {
        if (strlen($text) > 106) {
            throw new InvalidArgumentException('The menu URL must be at most 106 bytes. Use a shorter APP_URL.');
        }
        $bits = '0100'.str_pad(decbin(strlen($text)), 8, '0', STR_PAD_LEFT);
        foreach (unpack('C*', $text) ?: [] as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }
        $bits .= str_repeat('0', min(4, 864 - strlen($bits)));
        while (strlen($bits) % 8) {
            $bits .= '0';
        }
        $data = [];
        for ($i = 0; $i < strlen($bits); $i += 8) {
            $data[] = bindec(substr($bits, $i, 8));
        }
        $pad = 0;
        while (count($data) < 108) {
            $data[] = ($pad++ % 2 === 0 ? 236 : 17);
        }
        // Build the degree-26 Reed-Solomon generator over GF(256).
        $generator = [1];
        $root = 1;
        for ($i = 0; $i < 26; $i++) {
            $next = array_fill(0, count($generator) + 1, 0);
            foreach ($generator as $j => $value) {
                $next[$j] ^= $value;
                $next[$j + 1] ^= $this->multiply($value, $root);
            }
            $generator = $next;
            $root = $this->multiply($root, 2);
        }
        $remainder = array_fill(0, 26, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $remainder[0];
            array_shift($remainder);
            $remainder[] = 0;
            for ($j = 0; $j < 26; $j++) {
                $remainder[$j] ^= $this->multiply($generator[$j + 1], $factor);
            }
        }
        $stream = '';
        foreach (array_merge($data, $remainder) as $byte) {
            $stream .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }
        $size = 37;
        $m = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = $m;
        $set = function (int $x, int $y, bool $dark) use (&$m, &$reserved, $size) {
            if ($x >= 0 && $y >= 0 && $x < $size && $y < $size) {
                $m[$y][$x] = $dark;
                $reserved[$y][$x] = true;
            }
        };
        foreach ([[0, 0], [30, 0], [0, 30]] as [$left,$top]) {
            for ($dy = -1; $dy <= 7; $dy++) {
                for ($dx = -1; $dx <= 7; $dx++) {
                    $inside = $dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6;
                    $dark = $inside && ($dx === 0 || $dy === 0 || $dx === 6 || $dy === 6 || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4));
                    $set($left + $dx, $top + $dy, $dark);
                }
            }
        }
        for ($i = 8; $i < $size - 8; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $set(30 + $dx, 30 + $dy, max(abs($dx), abs($dy)) !== 1);
            }
        }
        // Two copies of format information: L = 01, mask = 000, BCH generator 0x537.
        $value = 8;
        $r = $value;
        for ($i = 0; $i < 10; $i++) {
            $r = ($r << 1) ^ (($r >> 9) * 0x537);
        }$format = (($value << 10) | $r) ^ 0x5412;
        $f = fn ($i) => (bool) (($format >> $i) & 1);
        for ($i = 0; $i <= 5; $i++) {
            $set(8, $i, $f($i));
        }$set(8, 7, $f(6));
        $set(8, 8, $f(7));
        $set(7, 8, $f(8));
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, $f($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, $f($i));
        }for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, $f($i));
        }$set(8, $size - 8, true);
        $offset = 0;
        $up = true;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $y = $up ? $size - 1 - $step : $step;
                for ($column = 0; $column < 2; $column++) {
                    $x = $right - $column;
                    if ($reserved[$y][$x]) {
                        continue;
                    }
                    $bit = $offset < strlen($stream) && $stream[$offset] === '1';
                    $offset++;
                    $m[$y][$x] = $bit ^ (($x + $y) % 2 === 0);
                }
            }$up = ! $up;
        }

        return $m;
    }

    private function multiply(int $a, int $b): int
    {
        $answer = 0;
        while ($b) {
            if ($b & 1) {
                $answer ^= $a;
            }$a <<= 1;
            if ($a & 256) {
                $a ^= 0x11D;
            }$b >>= 1;
        }

        return $answer;
    }

    public function svg(string $url, string $brand): string
    {
        $m = $this->matrix($url);
        $label = htmlspecialchars($brand, ENT_QUOTES | ENT_XML1, 'UTF-8');
        // Four-module quiet zone; branding sits entirely outside the symbol.
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 450 525" role="img" aria-label="Menu QR code"><rect width="450" height="525" fill="white"/><g fill="#102d2c">';
        foreach ($m as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $svg .= '<rect x="'.(($x + 4) * 10).'" y="'.(($y + 4) * 10).'" width="10" height="10"/>';
                }
            }
        }

        return $svg.'</g><text x="225" y="478" text-anchor="middle" font-family="Georgia,serif" font-size="25" fill="#125f60">'.$label.'</text><text x="225" y="505" text-anchor="middle" font-family="sans-serif" font-size="14" fill="#125f60">Scan to explore our menu</text></svg>';
    }
}
````

## app/Support/Money.php

````php
<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    // Decimal strings -> integer hundredths. No floating point in order calculations.
    public static function minor(string|int $value): int
    {
        if (! preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/', (string) $value, $m)) {
            throw new InvalidArgumentException('Use a non-negative amount with at most two decimal places.');
        }

        return ((int) $m[1]) * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    public static function decimal(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function percent(int $amount, string $percent): int
    {
        return intdiv($amount * self::minor($percent) + 5000, 10000);
    }
}
````

## app/Support/PasswordRules.php

````php
<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

class PasswordRules
{
    public static function rules(): array
    {
        return [
            'required', 'string', 'confirmed',
            Password::min(8)->letters()->numbers(),
            function (string $attribute, mixed $value, Closure $fail): void {
                // Bcrypt's limit is measured in bytes, including Unicode passwords.
                if (is_string($value) && strlen($value) > 72) {
                    $fail('The password must not exceed 72 bytes.');
                }
            },
        ];
    }
}
````

## artisan

````php
#!/usr/bin/env php
<?php

use Illuminate\Foundation\Application;
use Symfony\Component\Console\Input\ArgvInput;

define('LARAVEL_START', microtime(true));

// Register the Composer autoloader...
require __DIR__.'/vendor/autoload.php';

// Bootstrap Laravel and handle the command...
/** @var Application $app */
$app = require_once __DIR__.'/bootstrap/app.php';

$status = $app->handleCommand(new ArgvInput);

exit($status);
````

## bootstrap/app.php

````php
<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->web(append: [PreventBackHistory::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Keep Laravel's default exception handling.
    })->create();
````

## bootstrap/providers.php

````php
<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
];
````

## composer.json

````json
{
    "$schema": "https://getcomposer.org/schema.json",
    "name": "crema-co/cafe-management",
    "type": "project",
    "description": "Crema & Co. cafe management and customer experience system",
    "keywords": [
        "laravel",
        "framework"
    ],
    "license": "MIT",
    "require": {
        "php": "^8.2",
        "laravel/framework": "^12.0"
    },
    "require-dev": {
        "fakerphp/faker": "^1.23",
        "laravel/pint": "^1.24",
        "mockery/mockery": "^1.6",
        "nunomaduro/collision": "^8.6",
        "phpunit/phpunit": "^11.5.50"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "scripts": {
        "setup": [
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
            "@php artisan key:generate"
        ],
        "dev": "@php artisan serve",
        "test": [
            "@php artisan config:clear --ansi",
            "@php artisan test"
        ],
        "post-autoload-dump": [
            "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
            "@php artisan package:discover --ansi"
        ],
        "post-update-cmd": [
            "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
        ],
        "post-root-package-install": [
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\""
        ],
        "pre-package-uninstall": [
            "Illuminate\\Foundation\\ComposerScripts::prePackageUninstall"
        ]
    },
    "extra": {
        "laravel": {
            "dont-discover": []
        }
    },
    "config": {
        "optimize-autoloader": true,
        "preferred-install": "dist",
        "sort-packages": true,
        "allow-plugins": {
            "pestphp/pest-plugin": true,
            "php-http/discovery": true
        },
        "platform": {
            "php": "8.2.30"
        }
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
````

## config/app.php

````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'Asia/Dhaka',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
````

## config/auth.php

````php
<?php

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | This option defines the default authentication "guard" and password
    | reset "broker" for your application. You may change these values
    | as required, but they're a perfect start for most applications.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Next, you may define every authentication guard for your application.
    | Of course, a great default configuration has been defined for you
    | which utilizes session storage plus the Eloquent user provider.
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | Supported: "session"
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | All authentication guards have a user provider, which defines how the
    | users are actually retrieved out of your database or other storage
    | system used by the application. Typically, Eloquent is utilized.
    |
    | If you have multiple user tables or models you may configure multiple
    | providers to represent the model / table. These providers may then
    | be assigned to any extra authentication guards you have defined.
    |
    | Supported: "database", "eloquent"
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | These configuration options specify the behavior of Laravel's password
    | reset functionality, including the table utilized for token storage
    | and the user provider that is invoked to actually retrieve users.
    |
    | The expiry time is the number of minutes that each reset token will be
    | considered valid. This security feature keeps tokens short-lived so
    | they have less time to be guessed. You may change this as needed.
    |
    | The throttle setting is the number of seconds a user must wait before
    | generating more password reset tokens. This prevents the user from
    | quickly generating a very large amount of password reset tokens.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | Here you may define the number of seconds before a password confirmation
    | window expires and users are asked to re-enter their password via the
    | confirmation screen. By default, the timeout lasts for three hours.
    |
    */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
````

## config/cache.php

````php
<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Cache Store
    |--------------------------------------------------------------------------
    |
    | This option controls the default cache store that will be used by the
    | framework. This connection is utilized if another isn't explicitly
    | specified when running a cache operation inside the application.
    |
    */

    'default' => env('CACHE_STORE', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Cache Stores
    |--------------------------------------------------------------------------
    |
    | Here you may define all of the cache "stores" for your application as
    | well as their drivers. You may even define multiple stores for the
    | same cache driver to group types of items stored in your caches.
    |
    | Supported drivers: "array", "database", "file", "memcached",
    |                    "redis", "dynamodb", "octane",
    |                    "failover", "null"
    |
    */

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_CACHE_CONNECTION'),
            'table' => env('DB_CACHE_TABLE', 'cache'),
            'lock_connection' => env('DB_CACHE_LOCK_CONNECTION'),
            'lock_table' => env('DB_CACHE_LOCK_TABLE'),
        ],

        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/data'),
        ],

        'memcached' => [
            'driver' => 'memcached',
            'persistent_id' => env('MEMCACHED_PERSISTENT_ID'),
            'sasl' => [
                env('MEMCACHED_USERNAME'),
                env('MEMCACHED_PASSWORD'),
            ],
            'options' => [
                // Memcached::OPT_CONNECT_TIMEOUT => 2000,
            ],
            'servers' => [
                [
                    'host' => env('MEMCACHED_HOST', '127.0.0.1'),
                    'port' => env('MEMCACHED_PORT', 11211),
                    'weight' => 100,
                ],
            ],
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_CACHE_CONNECTION', 'cache'),
            'lock_connection' => env('REDIS_CACHE_LOCK_CONNECTION', 'default'),
        ],

        'dynamodb' => [
            'driver' => 'dynamodb',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'table' => env('DYNAMODB_CACHE_TABLE', 'cache'),
            'endpoint' => env('DYNAMODB_ENDPOINT'),
        ],

        'octane' => [
            'driver' => 'octane',
        ],

        'failover' => [
            'driver' => 'failover',
            'stores' => [
                'database',
                'array',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Key Prefix
    |--------------------------------------------------------------------------
    |
    | When utilizing the APC, database, memcached, Redis, and DynamoDB cache
    | stores, there might be other applications using the same cache. For
    | that reason, you may prefix every cache key to avoid collisions.
    |
    */

    'prefix' => env('CACHE_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-cache-'),

];
````

## config/cafe.php

````php
<?php

return ['pickup_min_minutes' => 15, 'pickup_max_days' => 7, 'menu_poll_seconds' => 5];
````

## config/database.php

````php
<?php

use Illuminate\Support\Str;
use Pdo\Mysql;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
            'busy_timeout' => null,
            'journal_mode' => null,
            'synchronous' => null,
            'transaction_mode' => 'DEFERRED',
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                (PHP_VERSION_ID >= 80500 ? Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ], fn ($value) => $value !== null) : [],
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                (PHP_VERSION_ID >= 80500 ? Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ], fn ($value) => $value !== null) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug((string) env('APP_NAME', 'laravel')).'-database-'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
````

## config/filesystems.php

````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
````

## config/logging.php

````php
<?php

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\SyslogUdpHandler;
use Monolog\Processor\PsrLogMessageProcessor;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that is utilized to write
    | messages to your logs. The value provided here should match one of
    | the channels present in the list of "channels" configured below.
    |
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    /*
    |--------------------------------------------------------------------------
    | Deprecations Log Channel
    |--------------------------------------------------------------------------
    |
    | This option controls the log channel that should be used to log warnings
    | regarding deprecated PHP and library features. This allows you to get
    | your application ready for upcoming major versions of dependencies.
    |
    */

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Laravel
    | utilizes the Monolog PHP logging library, which includes a variety
    | of powerful log handlers and formatters that you're free to use.
    |
    | Available drivers: "single", "daily", "slack", "syslog",
    |                    "errorlog", "monolog", "custom", "stack"
    |
    */

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', (string) env('LOG_STACK', 'single')),
            'ignore_exceptions' => false,
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => env('LOG_SLACK_USERNAME', env('APP_NAME', 'Laravel')),
            'emoji' => env('LOG_SLACK_EMOJI', ':boom:'),
            'level' => env('LOG_LEVEL', 'critical'),
            'replace_placeholders' => true,
        ],

        'papertrail' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => env('LOG_PAPERTRAIL_HANDLER', SyslogUdpHandler::class),
            'handler_with' => [
                'host' => env('PAPERTRAIL_URL'),
                'port' => env('PAPERTRAIL_PORT'),
                'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),
            ],
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'stderr' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => StreamHandler::class,
            'handler_with' => [
                'stream' => 'php://stderr',
            ],
            'formatter' => env('LOG_STDERR_FORMATTER'),
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => env('LOG_LEVEL', 'debug'),
            'facility' => env('LOG_SYSLOG_FACILITY', LOG_USER),
            'replace_placeholders' => true,
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];
````

## config/mail.php

````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    'mailers' => [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Laravel')),
    ],

];
````

## config/queue.php

````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Queue Connection Name
    |--------------------------------------------------------------------------
    |
    | Laravel's queue supports a variety of backends via a single, unified
    | API, giving you convenient access to each backend using identical
    | syntax for each. The default queue connection is defined below.
    |
    */

    'default' => env('QUEUE_CONNECTION', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Queue Connections
    |--------------------------------------------------------------------------
    |
    | Here you may configure the connection options for every queue backend
    | used by your application. An example configuration is provided for
    | each backend supported by Laravel. You're also free to add more.
    |
    | Drivers: "sync", "database", "beanstalkd", "sqs", "redis",
    |          "deferred", "background", "failover", "null"
    |
    */

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => env('DB_QUEUE_CONNECTION'),
            'table' => env('DB_QUEUE_TABLE', 'jobs'),
            'queue' => env('DB_QUEUE', 'default'),
            'retry_after' => (int) env('DB_QUEUE_RETRY_AFTER', 90),
            'after_commit' => false,
        ],

        'beanstalkd' => [
            'driver' => 'beanstalkd',
            'host' => env('BEANSTALKD_QUEUE_HOST', 'localhost'),
            'queue' => env('BEANSTALKD_QUEUE', 'default'),
            'retry_after' => (int) env('BEANSTALKD_QUEUE_RETRY_AFTER', 90),
            'block_for' => 0,
            'after_commit' => false,
        ],

        'sqs' => [
            'driver' => 'sqs',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'prefix' => env('SQS_PREFIX', 'https://sqs.us-east-1.amazonaws.com/your-account-id'),
            'queue' => env('SQS_QUEUE', 'default'),
            'suffix' => env('SQS_SUFFIX'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'after_commit' => false,
        ],

        'redis' => [
            'driver' => 'redis',
            'connection' => env('REDIS_QUEUE_CONNECTION', 'default'),
            'queue' => env('REDIS_QUEUE', 'default'),
            'retry_after' => (int) env('REDIS_QUEUE_RETRY_AFTER', 90),
            'block_for' => null,
            'after_commit' => false,
        ],

        'deferred' => [
            'driver' => 'deferred',
        ],

        'background' => [
            'driver' => 'background',
        ],

        'failover' => [
            'driver' => 'failover',
            'connections' => [
                'database',
                'deferred',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Job Batching
    |--------------------------------------------------------------------------
    |
    | The following options configure the database and table that store job
    | batching information. These options can be updated to any database
    | connection and table which has been defined by your application.
    |
    */

    'batching' => [
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'job_batches',
    ],

    /*
    |--------------------------------------------------------------------------
    | Failed Queue Jobs
    |--------------------------------------------------------------------------
    |
    | These options configure the behavior of failed queue job logging so you
    | can control how and where failed jobs are stored. Laravel ships with
    | support for storing failed jobs in a simple file or in a database.
    |
    | Supported drivers: "database-uuids", "dynamodb", "file", "null"
    |
    */

    'failed' => [
        'driver' => env('QUEUE_FAILED_DRIVER', 'database-uuids'),
        'database' => env('DB_CONNECTION', 'sqlite'),
        'table' => 'failed_jobs',
    ],

];
````

## config/services.php

````php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
````

## config/session.php

````php
<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Session Driver
    |--------------------------------------------------------------------------
    |
    | This option determines the default session driver that is utilized for
    | incoming requests. Laravel supports a variety of storage options to
    | persist session data. Database storage is a great default choice.
    |
    | Supported: "file", "cookie", "database", "memcached",
    |            "redis", "dynamodb", "array"
    |
    */

    'driver' => env('SESSION_DRIVER', 'database'),

    /*
    |--------------------------------------------------------------------------
    | Session Lifetime
    |--------------------------------------------------------------------------
    |
    | Here you may specify the number of minutes that you wish the session
    | to be allowed to remain idle before it expires. If you want them
    | to expire immediately when the browser is closed then you may
    | indicate that via the expire_on_close configuration option.
    |
    */

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
    |--------------------------------------------------------------------------
    | Session Encryption
    |--------------------------------------------------------------------------
    |
    | This option allows you to easily specify that all of your session data
    | should be encrypted before it's stored. All encryption is performed
    | automatically by Laravel and you may use the session like normal.
    |
    */

    'encrypt' => env('SESSION_ENCRYPT', false),

    /*
    |--------------------------------------------------------------------------
    | Session File Location
    |--------------------------------------------------------------------------
    |
    | When utilizing the "file" session driver, the session files are placed
    | on disk. The default storage location is defined here; however, you
    | are free to provide another location where they should be stored.
    |
    */

    'files' => storage_path('framework/sessions'),

    /*
    |--------------------------------------------------------------------------
    | Session Database Connection
    |--------------------------------------------------------------------------
    |
    | When using the "database" or "redis" session drivers, you may specify a
    | connection that should be used to manage these sessions. This should
    | correspond to a connection in your database configuration options.
    |
    */

    'connection' => env('SESSION_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Session Database Table
    |--------------------------------------------------------------------------
    |
    | When using the "database" session driver, you may specify the table to
    | be used to store sessions. Of course, a sensible default is defined
    | for you; however, you're welcome to change this to another table.
    |
    */

    'table' => env('SESSION_TABLE', 'sessions'),

    /*
    |--------------------------------------------------------------------------
    | Session Cache Store
    |--------------------------------------------------------------------------
    |
    | When using one of the framework's cache driven session backends, you may
    | define the cache store which should be used to store the session data
    | between requests. This must match one of your defined cache stores.
    |
    | Affects: "dynamodb", "memcached", "redis"
    |
    */

    'store' => env('SESSION_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Session Sweeping Lottery
    |--------------------------------------------------------------------------
    |
    | Some session drivers must manually sweep their storage location to get
    | rid of old sessions from storage. Here are the chances that it will
    | happen on a given request. By default, the odds are 2 out of 100.
    |
    */

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Name
    |--------------------------------------------------------------------------
    |
    | Here you may change the name of the session cookie that is created by
    | the framework. Typically, you should not need to change this value
    | since doing so does not grant a meaningful security improvement.
    |
    */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug((string) env('APP_NAME', 'laravel')).'-session'
    ),

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Path
    |--------------------------------------------------------------------------
    |
    | The session cookie path determines the path for which the cookie will
    | be regarded as available. Typically, this will be the root path of
    | your application, but you're free to change this when necessary.
    |
    */

    'path' => env('SESSION_PATH', '/'),

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Domain
    |--------------------------------------------------------------------------
    |
    | This value determines the domain and subdomains the session cookie is
    | available to. By default, the cookie will be available to the root
    | domain without subdomains. Typically, this shouldn't be changed.
    |
    */

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | HTTPS Only Cookies
    |--------------------------------------------------------------------------
    |
    | By setting this option to true, session cookies will only be sent back
    | to the server if the browser has a HTTPS connection. This will keep
    | the cookie from being sent to you when it can't be done securely.
    |
    */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Access Only
    |--------------------------------------------------------------------------
    |
    | Setting this value to true will prevent JavaScript from accessing the
    | value of the cookie and the cookie will only be accessible through
    | the HTTP protocol. It's unlikely you should disable this option.
    |
    */

    'http_only' => env('SESSION_HTTP_ONLY', true),

    /*
    |--------------------------------------------------------------------------
    | Same-Site Cookies
    |--------------------------------------------------------------------------
    |
    | This option determines how your cookies behave when cross-site requests
    | take place, and can be used to mitigate CSRF attacks. By default, we
    | will set this value to "lax" to permit secure cross-site requests.
    |
    | See: https://developer.mozilla.org/en-US/docs/Web/HTTP/Headers/Set-Cookie#samesitesamesite-value
    |
    | Supported: "lax", "strict", "none", null
    |
    */

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /*
    |--------------------------------------------------------------------------
    | Partitioned Cookies
    |--------------------------------------------------------------------------
    |
    | Setting this value to true will tie the cookie to the top-level site for
    | a cross-site context. Partitioned cookies are accepted by the browser
    | when flagged "secure" and the Same-Site attribute is set to "none".
    |
    */

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
````

## database/factories/UserFactory.php

````php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'role' => User::ROLE_CUSTOMER,
            'phone' => null,
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Coffee123!'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
````

## database/migrations/0001_01_01_000000_create_users_table.php

````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
````

## database/migrations/0001_01_01_000001_create_cache_table.php

````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
````

## database/migrations/0001_01_01_000002_create_jobs_table.php

````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }
};
````

## database/migrations/2026_11_11_000001_add_cafe_fields_to_users_table.php

````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 25)->nullable();
            $table->enum('role', ['admin', 'staff', 'customer'])->default('customer')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'role']);
        });
    }
};
````

## database/migrations/2026_12_10_000001_create_menu_and_order_tables.php

````php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('digital_menus', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->string('tagline', 150)->default('Sip through the Crema');
            $t->timestamps();
        });
        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('digital_menu_id')->nullable()->constrained()->nullOnDelete();
            $t->string('kind', 20)->default('regular');
            $t->string('name', 100);
            $t->string('category', 40);
            $t->text('description')->nullable();
            $t->decimal('price', 10, 2);
            $t->decimal('vat_rate', 5, 2)->default(0);
            $t->boolean('is_available')->default(true);
            $t->timestamps();
            $t->index(['category', 'is_available']);
        });
        Schema::create('combo_menu_item', function (Blueprint $t) {
            $t->foreignId('combo_id')->constrained('menu_items')->cascadeOnDelete();
            $t->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            $t->primary(['combo_id', 'menu_item_id']);
        });
        Schema::create('add_ons', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->decimal('extra_price', 10, 2);
            $t->boolean('is_available')->default(true);
            $t->timestamps();
        });
        Schema::create('add_on_menu_item', function (Blueprint $t) {
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('add_on_id')->constrained()->cascadeOnDelete();
            $t->primary(['menu_item_id', 'add_on_id']);
        });
        Schema::create('menu_item_pairings', function (Blueprint $t) {
            $t->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('dessert_id')->constrained('menu_items')->cascadeOnDelete();
            $t->primary(['menu_item_id', 'dessert_id']);
        });
        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('name', 100);
            $t->decimal('discount_percent', 5, 2);
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->decimal('minimum_spend', 10, 2)->default(0);
            $t->boolean('is_enabled')->default(true);
            $t->string('code', 30)->nullable()->unique();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('times_used')->default(0);
            $t->timestamps();
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->nullable()->unique();
            $t->uuid('submission_key')->unique();
            $t->string('tracking_token', 64)->unique();
            $t->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('customer_name', 100)->nullable();
            $t->string('customer_phone', 25)->nullable();
            $t->string('order_type', 15);
            $t->string('status', 20)->default('pending');
            $t->dateTime('pickup_at')->nullable();
            $t->string('payment_status', 15)->default('unpaid');
            $t->string('payment_method', 15)->nullable();
            $t->dateTime('paid_at')->nullable();
            $t->decimal('tendered_amount', 12, 2)->nullable();
            $t->decimal('change_amount', 12, 2)->nullable();
            $t->foreignId('promotion_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('promotion_name', 100)->nullable();
            $t->string('coupon_code', 30)->nullable();
            $t->decimal('discount_percent', 5, 2)->default(0);
            foreach (['subtotal', 'discount_amount', 'vat_amount', 'total'] as $field) {
                $t->decimal($field, 12, 2)->default(0);
            }
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            $t->string('name', 100);
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 10, 2);
            $t->decimal('vat_rate', 5, 2);
            $t->string('note', 300)->nullable();
            $t->json('combo_contents')->nullable();
            foreach (['subtotal', 'discount_amount', 'vat_amount', 'line_total'] as $field) {
                $t->decimal($field, 12, 2);
            }
            $t->timestamps();
        });
        Schema::create('order_add_ons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $t->foreignId('add_on_id')->constrained()->restrictOnDelete();
            $t->string('name', 80);
            $t->unsignedInteger('quantity');
            $t->decimal('unit_price', 10, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['order_add_ons', 'order_items', 'orders', 'promotions', 'menu_item_pairings', 'add_on_menu_item', 'add_ons', 'combo_menu_item', 'menu_items', 'digital_menus'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
````

## database/seeders/DatabaseSeeder.php

````php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // No default credentials. Use php artisan cafe:create-user instead.
    }
}
````

## phpunit.xml

````xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="tests/bootstrap.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>app</directory>
        </include>
    </source>
    <php>
        <env name="APP_ENV" value="testing" force="true"/>
        <env name="APP_KEY" value="base64:YWJjZGVmZ2hpamtsbW5vcHFyc3R1dnd4eXoxMjM0NTY=" force="true"/>
        <env name="APP_MAINTENANCE_DRIVER" value="file" force="true"/>
        <env name="BCRYPT_ROUNDS" value="4" force="true"/>
        <env name="BROADCAST_CONNECTION" value="null" force="true"/>
        <env name="CACHE_STORE" value="array" force="true"/>
        <env name="DB_CONNECTION" value="sqlite" force="true"/>
        <env name="DB_DATABASE" value=":memory:" force="true"/>
        <env name="DB_URL" value="" force="true"/>
        <env name="MAIL_MAILER" value="array" force="true"/>
        <env name="QUEUE_CONNECTION" value="sync" force="true"/>
        <env name="SESSION_DRIVER" value="array" force="true"/>
        <env name="PULSE_ENABLED" value="false" force="true"/>
        <env name="TELESCOPE_ENABLED" value="false" force="true"/>
        <env name="NIGHTWATCH_ENABLED" value="false" force="true"/>
    </php>
</phpunit>
````

## public/css/cafe.css

````css
:root { --crema: #125f60; --crema-dark: #0b4849; --paper: #faf8f3; }
body { background: var(--paper); color: #263b3b; min-height: 100vh; display: flex; flex-direction: column; }
main { flex: 1; }
a { color: var(--crema); text-underline-offset: .2em; }
a:hover { color: var(--crema-dark); }
.brand, .brand-heading { font-family: Georgia, 'Times New Roman', serif; }
.brand { color: var(--crema); font-size: 1.8rem; line-height: 1; }
.brand-subtitle { display: block; font: .58rem system-ui, sans-serif; letter-spacing: .17em; margin-top: .5rem; }
.eyebrow { font-size: .74rem; font-weight: 700; letter-spacing: .14em; color: var(--crema); }
.hero { background: #eeeae1; }
.brand-panel { background: #bfded7; color: var(--crema-dark); }
.card { border-color: #e0e5df; border-radius: 1rem; box-shadow: 0 6px 26px rgb(26 55 46 / 4%); }
.auth-card { max-width: 540px; }
.form-control { min-height: 46px; border-color: #b5c2bd; }
.form-control:focus { border-color: var(--crema); box-shadow: 0 0 0 .2rem rgb(18 95 96 / 16%); }
.btn-primary { --bs-btn-bg: var(--crema); --bs-btn-border-color: var(--crema); --bs-btn-hover-bg: var(--crema-dark); --bs-btn-hover-border-color: var(--crema-dark); --bs-btn-active-bg: var(--crema-dark); --bs-btn-active-border-color: var(--crema-dark); }
.btn-outline-primary { --bs-btn-color: var(--crema); --bs-btn-border-color: var(--crema); --bs-btn-hover-bg: var(--crema); --bs-btn-hover-border-color: var(--crema); --bs-btn-active-bg: var(--crema-dark); --bs-btn-active-border-color: var(--crema-dark); }
.btn { padding: .65rem 1.1rem; }
.form-check-input:checked { background-color: var(--crema); border-color: var(--crema); }
.skip-link { position: absolute; z-index: 1100; background: white; padding: 1rem; }
@media (max-width: 575px) { main.container { padding-top: 2rem !important; } .display-4 { font-size: 2.6rem; } }

.menu-sold-out{opacity:.7}.qr-image{display:block;width:100%;max-width:450px;height:auto;margin:0 auto}.table th,.table td{padding:1rem}.table th{font-size:.8rem;color:#536765}.status-pending{background:#f6e4b8;color:#684c10}.status-preparing{background:#d8e9f4;color:#17516d}.status-ready{background:#cce6d6;color:#165d3a}.status-completed{background:#dce5e1;color:#304c43}.status-cancelled{background:#f0d9d9;color:#7e2929}.order-line{border-left:4px solid #b6d4ca}.sticky-order{position:sticky;top:1rem}.form-select{min-height:46px}.addon-option{background:#f3f6f3;padding:.65rem;border-radius:.5rem}.order-price-note{font-size:.8rem;color:#526c64}@media print{nav,footer,.btn{display:none!important}.qr-image{max-width:450px}body{background:white}}
````

## public/js/cafe.js

````javascript
document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-password-target]');
    if (!button) return;
    const input = document.getElementById(button.dataset.passwordTarget);
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.textContent = show ? 'Hide' : 'Show';
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + 'password');
});

// Recheck authentication if a browser restores an old page from its back/forward cache.
window.addEventListener('pageshow', function (event) {
    if (event.persisted) window.location.reload();
});


// Public menu and status use small same-origin fetch requests, without a frontend framework.
const liveMenu = document.querySelector('[data-live-menu]');
if (liveMenu) setInterval(async () => {
    if (document.hidden) return;
    try {
        const response = await fetch(liveMenu.dataset.liveMenu, {headers: {'Accept':'application/json'}});
        if (response.ok) { const data = await response.json(); liveMenu.innerHTML = data.html; }
    } catch (_) { /* Retain the last visible menu during a connection interruption. */ }
}, 5000);
const liveOrder = document.querySelector('[data-order-live]');
if (liveOrder) {
    const timer = setInterval(async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(liveOrder.dataset.orderLive, {headers: {'Accept':'application/json'}});
            if (!response.ok) return;
            const data = await response.json();
            document.getElementById('tracking-status').textContent = data.status.charAt(0).toUpperCase()+data.status.slice(1);
            document.getElementById('tracking-payment').textContent = data.payment_status.charAt(0).toUpperCase()+data.payment_status.slice(1);
            document.getElementById('tracking-refresh').textContent = 'Last checked: '+data.updated_at+' (Dhaka time)';
            if (['completed','cancelled'].includes(data.status)) clearInterval(timer);
        } catch (_) { document.getElementById('tracking-refresh').textContent = 'Connection interrupted. Retrying automatically.'; }
    }, 5000);
}
const builder = document.getElementById('order-builder');
if (builder) {
    const catalog = JSON.parse(document.getElementById('order-catalog').textContent);
    const initial = JSON.parse(document.getElementById('order-initial').textContent);
    const holder = document.getElementById('order-lines');
    let serial = 0;
    const el = (tag, cls, text) => { const node=document.createElement(tag); if(cls)node.className=cls;if(text!==undefined)node.textContent=text;return node; };
    const input = (name,type,value) => {const node=el('input','form-control');node.name=name;node.type=type;node.value=value??'';return node;};
    function row(data={}) {
        const i=serial++, box=el('section','card p-4 mb-3 order-line');
        const top=el('div','d-flex justify-content-between align-items-center mb-3');top.append(el('h2','h5 mb-0','Choose your item'));
        const remove=el('button','btn btn-sm btn-outline-danger','Remove');remove.type='button';remove.addEventListener('click',()=>box.remove());top.append(remove);box.append(top);
        const select=el('select','form-select mb-3');select.name=`items[${i}][menu_item_id]`;select.id=`item-${i}`;select.required=true;
        const label=el('label','form-label','Menu item');label.htmlFor=select.id;box.append(label);
        const placeholder=el('option','','Choose an item');placeholder.value='';select.append(placeholder);
        for(const product of catalog){const option=el('option','',`${product.name} — BDT ${product.price} + ${product.vat_rate}% VAT${product.available?'':' (sold out)'}`);option.value=product.id;option.disabled=!product.available;option.selected=String(product.id)===String(data.menu_item_id);select.append(option);}
        box.append(select);
        const qty=input(`items[${i}][quantity]`,'number',data.quantity??1);qty.min='1';qty.max='50';qty.required=true;qty.id=`qty-${i}`;
        const qtyLabel=el('label','form-label','Quantity');qtyLabel.htmlFor=qty.id;box.append(qtyLabel,qty);
        const note=input(`items[${i}][note]`,'text',data.note??'');note.maxLength=300;note.id=`note-${i}`;
        const noteLabel=el('label','form-label mt-3','Preparation note (optional)');noteLabel.htmlFor=note.id;box.append(noteLabel,note);
        const extras=el('fieldset','mt-3');box.append(extras);
        function addons(saved=[]) {
            extras.replaceChildren();
            const product=catalog.find(p=>String(p.id)===select.value);
            if(!product||!product.addons.length)return;
            extras.append(el('legend','h6','Add-ons per item'));
            product.addons.forEach((a,j)=>{
                const selected=saved.find(v=>String(v.add_on_id)===String(a.id));
                const wrap=el('div','addon-option d-flex align-items-center gap-3 mb-2');
                const check=input('','checkbox','1');check.className='form-check-input mt-0';check.removeAttribute('name');check.id=`addon-${i}-${j}`;check.disabled=!a.available;check.checked=!!selected&&a.available;
                const lab=el('label','flex-grow-1',`${a.name} (+ BDT ${a.price})${a.available?'':' — unavailable'}`);lab.htmlFor=check.id;
                const hidden=input(`items[${i}][addons][${j}][add_on_id]`,'hidden',a.id);
                const count=input(`items[${i}][addons][${j}][quantity]`,'number',selected?.quantity??1);count.min='1';count.max='5';count.style.width='80px';count.setAttribute('aria-label',a.name+' quantity per item');
                const toggle=()=>{hidden.disabled=!check.checked;count.disabled=!check.checked;};check.addEventListener('change',toggle);toggle();wrap.append(check,lab,count,hidden);extras.append(wrap);
            });
        }
        select.addEventListener('change',()=>addons());addons(data.addons?Object.values(data.addons):[]);holder.append(box);
    }
    Object.values(initial).forEach(row);
    document.getElementById('add-order-line').addEventListener('click',()=>row());
    const type=builder.querySelector('[name="order_type"]'),pickup=builder.querySelector('[name="pickup_at"]');
    const pickupState=()=>{pickup.required=type.value==='pickup';};type.addEventListener('change',pickupState);pickupState();
    document.getElementById('quote-order').addEventListener('click',async()=>{
        const output=document.getElementById('quote-output');output.textContent='Calculating…';
        const data=new FormData(builder);data.delete('_method');
        try {
            const response=await fetch(builder.dataset.quoteUrl,{method:'POST',headers:{'Accept':'application/json'},body:data});
            const result=await response.json();
            if(!response.ok){output.textContent=Object.values(result.errors??{}).flat().join(' ')||'Please refresh, check your entries and try again.';return;}
            output.replaceChildren();
            for(const [key,label] of [['subtotal','Subtotal'],['discount_amount','Discount'],['vat_amount','VAT after discount'],['total','Total']])output.append(el('p','mb-1',`${label}: BDT ${result[key]}`));
            output.append(el('p','mt-2 mb-0',result.promotion?'Applied: '+result.promotion.name:'No promotion applied.'));
        } catch (_) {output.textContent='Could not calculate. Check your connection and login, then try again.';}
    });
    builder.addEventListener('submit',()=>{const button=builder.querySelector('[type="submit"]');button.disabled=true;button.textContent='Saving order…';});
}
````

## resources/views/admin/addons/index.blade.php

````blade
@extends('layouts.app')
@section('title','Add-ons')
@section('content')
<h1>Drink add-ons</h1><p class="text-secondary">Create add-ons here, then assign them to items in the menu editor. Existing orders keep their charged add-on prices.</p><x-form-errors />
<div class="row g-4"><div class="col-md-4"><form method="POST" action="{{ route('admin.addons.store') }}" class="card p-4">@csrf<h2 class="h5">New add-on</h2><x-form-input name="name" label="Name" maxlength="80" required /><x-form-input name="extra_price" label="Extra price (BDT)" type="number" step="0.01" min="0" max="2000" required /><input type="hidden" name="is_available" value="0"><label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="is_available" value="1" checked> Available</label><button class="btn btn-primary">Create add-on</button></form></div><div class="col-md-8">@foreach($addons as $a)<form method="POST" action="{{ route('admin.addons.update',$a) }}" class="card p-4 mb-3">@csrf @method('PATCH')<div class="row g-3"><div class="col-md-5"><label class="form-label" for="addon-name-{{ $a->id }}">Name</label><input class="form-control" id="addon-name-{{ $a->id }}" name="name" value="{{ $a->name }}" maxlength="80" required></div><div class="col-md-4"><label class="form-label" for="addon-price-{{ $a->id }}">Extra price (BDT)</label><input class="form-control" id="addon-price-{{ $a->id }}" name="extra_price" type="number" step="0.01" min="0" max="2000" value="{{ $a->extra_price }}" required></div><div class="col-md-3 d-flex flex-column justify-content-end"><input type="hidden" name="is_available" value="0"><label class="form-check mb-2"><input type="checkbox" class="form-check-input" name="is_available" value="1" @checked($a->is_available)> Available</label><button class="btn btn-outline-primary">Save</button></div></div></form>@endforeach</div></div>
@endsection
````

## resources/views/admin/menu/form.blade.php

````blade
@extends('layouts.app')
@section('title',$item->exists?'Edit menu item':'Create menu item')
@section('content')
<h1>{{ $item->exists?'Edit':'Create' }} {{ $item->kind==='combo'?'combo':'menu item' }}</h1><p class="text-secondary">Prices exclude VAT. Set the rate applicable to this item; VAT is added after discounts.</p><x-form-errors />
<form method="POST" action="{{ $item->exists?route('admin.menu.update',$item):route('admin.menu.store') }}" class="card p-4">@csrf @if($item->exists)@method('PATCH')@endif<input type="hidden" name="kind" value="{{ $item->kind }}">
<div class="row"><div class="col-md-7"><x-form-input name="name" label="Item name" :value="$item->name" maxlength="100" required /><label class="form-label" for="category">Category</label><select id="category" class="form-select mb-3" name="category">@foreach($item->kind==='combo'?['Combos']:['Hot Drinks','Cold Drinks','Desserts'] as $c)<option @selected(old('category',$item->category)===$c)>{{ $c }}</option>@endforeach</select><label for="description" class="form-label">Description</label><textarea class="form-control mb-3" id="description" name="description" maxlength="1000">{{ old('description',$item->description) }}</textarea></div><div class="col-md-5"><x-form-input name="price" label="Base price (BDT, before VAT)" type="number" step="0.01" min="0.01" max="10000" :value="$item->price" required /><x-form-input name="vat_rate" label="VAT rate (%)" type="number" step="0.01" min="0" max="100" :value="$item->vat_rate" required /><input type="hidden" name="is_available" value="0"><label class="form-check"><input class="form-check-input" type="checkbox" name="is_available" value="1" @checked(old('is_available',$item->is_available))> Available for sale</label></div></div>
@if($item->kind==='combo')<fieldset class="mt-4"><legend class="h5">Combo contents — select 2 to 8 distinct items</legend>@foreach($components as $c)<label class="form-check"><input class="form-check-input" type="checkbox" name="component_ids[]" value="{{ $c->id }}" @checked(in_array($c->id,old('component_ids',$item->exists?$item->components->pluck('id')->all():[])))> {{ $c->name }}</label>@endforeach</fieldset>@else<fieldset class="mt-4"><legend class="h5">Allowed add-ons</legend>@forelse($addons as $a)<label class="form-check"><input class="form-check-input" type="checkbox" name="addon_ids[]" value="{{ $a->id }}" @checked(in_array($a->id,old('addon_ids',$item->exists?$item->addOns->pluck('id')->all():[])))> {{ $a->name }} — BDT {{ $a->extra_price }}</label>@empty<p>Create add-ons from the Add-ons page first.</p>@endforelse</fieldset>@endif
<fieldset class="mt-4"><legend class="h5">Suggested dessert pairings</legend>@foreach($desserts as $d)<label class="form-check"><input class="form-check-input" type="checkbox" name="pairing_ids[]" value="{{ $d->id }}" @checked(in_array($d->id,old('pairing_ids',$item->exists?$item->pairings->pluck('id')->all():[])))> {{ $d->name }}</label>@endforeach</fieldset>
<div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Save item</button><a class="btn btn-outline-primary" href="{{ route('admin.menu.index') }}">Back</a></div></form>
@endsection
````

## resources/views/admin/menu/index.blade.php

````blade
@extends('layouts.app')
@section('title','Menu management')
@section('content')
<div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4"><div><p class="eyebrow">CREMA OPERATIONS</p><h1>Menu & availability</h1><p class="text-secondary">A sold-out component also makes its combos unavailable.</p></div>@if(auth()->user()->role==='admin')<div class="d-flex gap-2 flex-wrap"><a class="btn btn-primary" href="{{ route('admin.menu.create') }}">Add item</a><a class="btn btn-outline-primary" href="{{ route('admin.menu.create',['kind'=>'combo']) }}">Add combo</a><a class="btn btn-outline-primary" href="{{ route('admin.addons.index') }}">Add-ons</a><a class="btn btn-outline-primary" href="{{ route('admin.menu.settings') }}">Brand & QR</a></div>@endif</div>
<x-form-errors />
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Item</th><th>Category</th><th>Base price</th><th>VAT</th><th>Availability</th><th>Actions</th></tr></thead><tbody>@forelse($items as $item)<tr><td><strong>{{ $item->name }}</strong>@if($item->kind==='combo')<small class="d-block text-secondary">{{ $item->components->pluck('name')->join(' + ') }}</small>@endif</td><td>{{ $item->category }}</td><td>{{ $item->price }}</td><td>{{ $item->vat_rate }}%</td><td>{{ $item->effectiveAvailable()?'Available':'Sold out' }}</td><td><div class="d-flex flex-wrap gap-2"><form method="POST" action="{{ route('counter.availability.update',$item) }}">@csrf @method('PATCH')<input type="hidden" name="is_available" value="{{ $item->is_available?0:1 }}"><button class="btn btn-sm btn-outline-primary">{{ $item->is_available?'Mark sold out':'Mark available' }}</button></form>@if(auth()->user()->role==='admin')<a class="btn btn-sm btn-primary" href="{{ route('admin.menu.edit',$item) }}">Edit</a>@endif</div></td></tr>@empty<tr><td colspan="6" class="p-4">No menu items yet. An admin can add them above.</td></tr>@endforelse</tbody></table></div></div>
@endsection
````

## resources/views/admin/menu/settings.blade.php

````blade
@extends('layouts.app')
@section('title','Brand settings')
@section('content')
<h1>Brand & QR menu</h1><x-form-errors /><div class="card auth-card p-4"><form method="POST" action="{{ route('admin.menu.settings.update') }}">@csrf @method('PATCH')<x-form-input name="name" label="Cafe name" :value="$menu->name" maxlength="100" required /><x-form-input name="tagline" label="Tagline" :value="$menu->tagline" maxlength="150" required /><button class="btn btn-primary">Save branding</button><a class="btn btn-outline-primary" href="{{ route('menu.qr') }}">View / download QR</a></form></div>
@endsection
````

## resources/views/admin/promotions/form.blade.php

````blade
@extends('layouts.app')
@section('title','Promotion settings')
@section('content')
<h1>{{ $promotion->exists?'Edit':'Create' }} {{ $promotion->kind==='coupon'?'coupon':'happy hour' }}</h1><p class="text-secondary">Dates and times use Asia/Dhaka. The ending time is exclusive. Eligibility is checked when an order is placed, including pre-orders.</p><x-form-errors />
<form method="POST" action="{{ $promotion->exists?route('admin.promotions.update',$promotion):route('admin.promotions.store') }}" class="card p-4">@csrf @if($promotion->exists)@method('PATCH')@endif<input type="hidden" name="kind" value="{{ $promotion->kind }}"><div class="row"><div class="col-md-6"><x-form-input name="name" label="Promotion name" :value="$promotion->name" maxlength="100" required /><x-form-input name="discount_percent" label="Discount (%)" type="number" step="0.01" min="0.01" max="100" :value="$promotion->discount_percent" required /><x-form-input name="minimum_spend" label="Minimum spend before VAT (BDT)" type="number" step="0.01" min="0" :value="$promotion->minimum_spend" required /></div><div class="col-md-6"><x-form-input name="starts_at" label="Starts at (Dhaka time)" type="datetime-local" :value="$promotion->starts_at?->format('Y-m-d\TH:i')" required /><x-form-input name="ends_at" label="Ends at (Dhaka time)" type="datetime-local" :value="$promotion->ends_at?->format('Y-m-d\TH:i')" required />@if($promotion->kind==='coupon')<x-form-input name="code" label="Coupon code" :value="$promotion->code" maxlength="30" required /><x-form-input name="usage_limit" label="Maximum total uses (includes reserved unpaid orders)" type="number" min="1" max="1000000" :value="$promotion->usage_limit" required />@endif</div></div><input type="hidden" name="is_enabled" value="0"><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled',$promotion->is_enabled))> Enabled</label><div><button class="btn btn-primary">Save promotion</button><a class="btn btn-outline-primary" href="{{ route('admin.promotions.index') }}">Back</a></div></form>
@endsection
````

## resources/views/admin/promotions/index.blade.php

````blade
@extends('layouts.app')
@section('title','Promotions')
@section('content')
<div class="d-flex justify-content-between gap-3 flex-wrap mb-4"><div><h1>Happy hours & coupons</h1><p class="text-secondary">One promotion per order. A valid entered coupon takes priority; otherwise the best qualifying happy hour applies.</p></div><div><a class="btn btn-primary" href="{{ route('admin.promotions.create',['kind'=>'coupon']) }}">New coupon</a><a class="btn btn-outline-primary" href="{{ route('admin.promotions.create',['kind'=>'happy_hour']) }}">New happy hour</a></div></div>
<div class="card table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Promotion</th><th>Discount</th><th>Window (Dhaka time)</th><th>Minimum spend</th><th>Used / limit</th><th></th></tr></thead><tbody>@forelse($promotions as $p)<tr><td><strong>{{ $p->name }}</strong><small class="d-block">{{ $p->kind==='coupon'?$p->code:'Automatic happy hour' }} · {{ $p->isActive()?'Active now':($p->is_enabled?'Outside time window':'Disabled') }}</small></td><td>{{ $p->discount_percent }}%</td><td>{{ $p->starts_at->format('d M H:i') }} — {{ $p->ends_at->format('d M H:i') }}</td><td>{{ $p->minimum_spend }}</td><td>{{ $p->kind==='coupon'?$p->times_used.' / '.$p->usage_limit:'—' }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.promotions.edit',$p) }}">Edit</a></td></tr>@empty<tr><td colspan="6" class="p-4">No promotions configured.</td></tr>@endforelse</tbody></table></div>
@endsection
````

## resources/views/auth/forgot-password.blade.php

````blade
@extends('layouts.app')
@section('title', 'Forgot password')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <p class="eyebrow">LET'S GET YOU BACK IN</p><h1 class="h2">Forgot your password?</h1>
    <p class="text-secondary">Enter your email address to request a password reset link.</p>
    <x-form-errors />
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-form-input name="email" label="Email address" type="email" autocomplete="email" maxlength="254" required autofocus />
        <button class="btn btn-primary w-100" type="submit">Send reset link</button>
    </form>
    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}">Back to login</a></p>
</div></div>
@endsection
````

## resources/views/auth/login.blade.php

````blade
@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <p class="eyebrow">WELCOME BACK</p><h1 class="h2">Your next coffee awaits.</h1>
    <p class="text-secondary">Log in to your Crema & Co. account.</p>
    <x-form-errors />
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form-input name="email" label="Email address" type="email" autocomplete="email" maxlength="254" required autofocus />
        <x-form-input name="password" label="Password" type="password" autocomplete="current-password" required />
        <div class="d-flex flex-wrap gap-2 justify-content-between mb-4">
            <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))><label class="form-check-label" for="remember">Remember me</label></div>
            <a href="{{ route('password.request') }}">Forgot password?</a>
        </div>
        <button class="btn btn-primary w-100" type="submit">Log in</button>
    </form>
    <p class="text-center mt-4 mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
</div></div>
@endsection
````

## resources/views/auth/register.blade.php

````blade
@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <p class="eyebrow">YOUR CREMA ACCOUNT</p><h1 class="h2">A warm welcome.</h1>
    <p class="text-secondary">Create your customer account.</p>
    <x-form-errors />
    <form method="POST" action="{{ route('register') }}">
        @csrf
        <x-form-input name="name" label="Full name" autocomplete="name" maxlength="100" required autofocus />
        <x-form-input name="email" label="Email address" type="email" autocomplete="email" maxlength="254" required />
        <x-form-input name="phone" label="Phone number (optional)" type="tel" autocomplete="tel" maxlength="25" />
        <x-form-input name="password" label="Password" type="password" autocomplete="new-password" minlength="8" required help="Use at least 8 characters, including a letter and a number. Maximum 72 bytes." />
        <x-form-input name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100 mt-2" type="submit">Create account</button>
    </form>
    <p class="text-center mt-4 mb-0">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
</div></div>
@endsection
````

## resources/views/auth/reset-password.blade.php

````blade
@extends('layouts.app')
@section('title', 'Reset password')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <h1 class="h2">Choose a new password.</h1>
    <p class="text-secondary">Use a password you haven't used elsewhere.</p>
    <x-form-errors />
    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form-input name="email" label="Email address" type="email" :value="$email" autocomplete="email" maxlength="254" required />
        <x-form-input name="password" label="New password" type="password" autocomplete="new-password" minlength="8" required help="At least 8 characters, including a letter and a number. Maximum 72 bytes." />
        <x-form-input name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
        <button class="btn btn-primary w-100" type="submit">Reset password</button>
    </form>
    <p class="text-center mt-4 mb-0"><a href="{{ route('password.request') }}">Request another link</a></p>
</div></div>
@endsection
````

## resources/views/auth/verify-email.blade.php

````blade
@extends('layouts.app')
@section('title', 'Verify email')
@section('content')
<div class="auth-card card mx-auto"><div class="card-body p-4 p-md-5">
    <p class="eyebrow">ONE MORE STEP</p><h1 class="h2">Check your inbox.</h1>
    <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>.</p>
    <p class="text-secondary">Open the link in the browser where you are logged in. If you cannot find it, check your spam folder or request another link.</p>
    <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-primary w-100" type="submit">Resend verification link</button></form>
    <p class="mt-4 mb-0">Wrong email? <a href="{{ route('profile.edit') }}">Update your profile</a>.</p>
</div></div>
@endsection
````

## resources/views/components/form-errors.blade.php

````blade
@props(['bag' => 'default'])
@if ($errors->getBag($bag)->any())
    <div class="alert alert-danger" role="alert">
        <p class="mb-1 fw-semibold">Please check the following:</p>
        <ul class="mb-0">@foreach ($errors->getBag($bag)->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
````

## resources/views/components/form-input.blade.php

````blade
@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default', 'id' => null, 'help' => null])
@php
    $fieldId = $id ?? $name;
    $fieldErrors = $errors->getBag($bag);
@endphp
<div class="mb-3">
    <label for="{{ $fieldId }}" class="form-label">{{ $label }}</label>
    @if ($type === 'password')<div class="input-group">@endif
    <input
        type="{{ $type }}" id="{{ $fieldId }}" name="{{ $name }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->class(['form-control', 'is-invalid' => $fieldErrors->has($name)]) }}
        @if ($fieldErrors->has($name)) aria-invalid="true" @endif
        @if ($help || $fieldErrors->has($name)) aria-describedby="{{ $fieldId }}-help" @endif
    >
    @if ($type === 'password')
        <button class="btn btn-outline-secondary" type="button" data-password-target="{{ $fieldId }}" aria-controls="{{ $fieldId }}" aria-pressed="false" aria-label="Show {{ strtolower($label) }}">Show</button>
        </div>
    @endif
    <div id="{{ $fieldId }}-help">
        @if ($help)<div class="form-text">{{ $help }}</div>@endif
        @foreach ($fieldErrors->get($name) as $message)<div class="text-danger small mt-1">{{ $message }}</div>@endforeach
    </div>
</div>
````

## resources/views/dashboards/admin.blade.php

````blade
@extends('layouts.app')
@section('title', 'Admin dashboard')
@section('content')
<p class="eyebrow">CREMA & CO. / ADMIN</p>
<h1>Welcome, {{ auth()->user()->name }}.</h1><p class="lead text-secondary">Your cafe starts with good people.</p>
@include('dashboards.partials.account')
<div class="d-flex gap-3 flex-wrap mt-4"><a class="btn btn-primary" href="{{ route('profile.edit') }}">Manage my account</a><a class="btn btn-outline-primary" href="{{ route('staff.dashboard') }}">Staff workspace</a></div>
<div class="d-flex gap-3 flex-wrap mt-4"><a class="btn btn-outline-primary" href="{{ route('admin.menu.index') }}">Manage menu</a><a class="btn btn-outline-primary" href="{{ route('admin.addons.index') }}">Manage add-ons</a><a class="btn btn-outline-primary" href="{{ route('admin.promotions.index') }}">Happy hours & coupons</a><a class="btn btn-outline-primary" href="{{ route('counter.orders.index') }}">Counter orders</a></div>
@endsection
````

## resources/views/dashboards/customer.blade.php

````blade
@extends('layouts.app')
@section('title', 'My dashboard')
@section('content')
<p class="eyebrow">YOUR LITTLE CORNER OF CREMA</p>
<h1>Welcome, {{ auth()->user()->name }}.</h1><p class="lead text-secondary">It's lovely to have you here.</p>
@include('dashboards.partials.account')
<a class="btn btn-primary mt-4" href="{{ route('profile.edit') }}">Manage my account</a>
<div class="d-flex gap-3 flex-wrap mt-4"><a class="btn btn-outline-primary" href="{{ route('menu') }}">Browse menu</a><a class="btn btn-outline-primary" href="{{ route('orders.create') }}">Schedule pickup</a><a class="btn btn-outline-primary" href="{{ route('orders.mine') }}">My orders</a></div>
@endsection
````

## resources/views/dashboards/partials/account.blade.php

````blade
<section class="card mt-4"><div class="card-body p-4">
    <div class="d-flex align-items-center gap-3 mb-3"><h2 class="h5 mb-0">Account details</h2><span class="badge text-bg-success">Email verified</span></div>
    <dl class="row mb-0">
        <dt class="col-sm-3">Email</dt><dd class="col-sm-9 text-break">{{ auth()->user()->email }}</dd>
        <dt class="col-sm-3">Phone</dt><dd class="col-sm-9">{{ auth()->user()->phone ?? 'Not added' }}</dd>
        <dt class="col-sm-3">Account type</dt><dd class="col-sm-9">{{ ucfirst(auth()->user()->role) }}</dd>
        <dt class="col-sm-3">Joined</dt><dd class="col-sm-9 mb-0">{{ auth()->user()->created_at->format('d M Y') }}</dd>
    </dl>
</div></section>
````

## resources/views/dashboards/staff.blade.php

````blade
@extends('layouts.app')
@section('title', 'Staff dashboard')
@section('content')
<p class="eyebrow">CREMA & CO. / STAFF</p>
<h1>Hello, {{ auth()->user()->name }}.</h1><p class="lead text-secondary">Ready for another good day at Crema.</p>
@include('dashboards.partials.account')
<a class="btn btn-primary mt-4" href="{{ route('profile.edit') }}">Manage my account</a>
<div class="d-flex gap-3 flex-wrap mt-4"><a class="btn btn-outline-primary" href="{{ route('counter.orders.create') }}">New counter order</a><a class="btn btn-outline-primary" href="{{ route('counter.orders.index') }}">Order board</a><a class="btn btn-outline-primary" href="{{ route('counter.availability') }}">Update availability</a></div>
@endsection
````

## resources/views/errors/403.blade.php

````blade
@extends('layouts.app')
@section('title', '403')
@section('content')
<section class="auth-card mx-auto card"><div class="card-body p-5">
    <p class="eyebrow">403</p><h1 class="h3">You do not have permission to open this page.</h1>
    <a class="btn btn-primary mt-3" href="{{ route('home') }}">Return home</a>
</div></section>
@endsection
````

## resources/views/errors/404.blade.php

````blade
@extends('layouts.app')
@section('title', '404')
@section('content')
<section class="auth-card mx-auto card"><div class="card-body p-5">
    <p class="eyebrow">404</p><h1 class="h3">We could not find that page.</h1>
    <a class="btn btn-primary mt-3" href="{{ route('home') }}">Return home</a>
</div></section>
@endsection
````

## resources/views/errors/419.blade.php

````blade
@extends('layouts.app')
@section('title', '419')
@section('content')
<section class="auth-card mx-auto card"><div class="card-body p-5">
    <p class="eyebrow">419</p><h1 class="h3">Your session expired. Refresh the page and try again.</h1>
    <a class="btn btn-primary mt-3" href="{{ route('home') }}">Return home</a>
</div></section>
@endsection
````

## resources/views/errors/429.blade.php

````blade
@extends('layouts.app')
@section('title', '429')
@section('content')
<section class="auth-card mx-auto card"><div class="card-body p-5">
    <p class="eyebrow">429</p><h1 class="h3">Too many requests. Please wait a moment and try again.</h1>
    <a class="btn btn-primary mt-3" href="{{ route('home') }}">Return home</a>
</div></section>
@endsection
````

## resources/views/errors/500.blade.php

````blade
@extends('layouts.app')
@section('title', '500')
@section('content')
<section class="auth-card mx-auto card"><div class="card-body p-5">
    <p class="eyebrow">500</p><h1 class="h3">Something went wrong. Please try again shortly.</h1>
    <a class="btn btn-primary mt-3" href="{{ route('home') }}">Return home</a>
</div></section>
@endsection
````

## resources/views/home.blade.php

````blade
@extends('layouts.app')
@section('title', 'Welcome')
@section('content')
<section class="hero p-4 p-md-5 rounded-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <p class="eyebrow">WELCOME TO CREMA & CO.</p>
            <h1 class="display-4 brand-heading">Good coffee.<br>A little time for you.</h1>
            <p class="lead text-secondary mt-3 mb-4">Make yourself at home. Your Crema & Co. account starts here.</p>
            <div class="d-flex gap-3 flex-wrap"><a class="btn btn-primary btn-lg" href="{{ route('menu') }}">Explore our menu</a>
                @auth
                    <a class="btn btn-primary btn-lg" href="{{ route('dashboard') }}">My dashboard</a>
                    <a class="btn btn-outline-primary btn-lg" href="{{ route('profile.edit') }}">My profile</a>
                @else
                    <a class="btn btn-primary btn-lg" href="{{ route('register') }}">Join us</a>
                    <a class="btn btn-outline-primary btn-lg" href="{{ route('login') }}">Log in</a>
                @endauth
            </div>
        </div>
        <div class="col-lg-4"><div class="brand-panel rounded-4 p-5 text-center"><p class="h1 brand-heading mb-3">Crema<br>& Co.</p><p class="mb-0">Sip through the Crema</p></div></div>
    </div>
</section>
@endsection
````

## resources/views/layouts/app.blade.php

````blade
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Welcome') | Crema & Co.</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/cafe.css') }}">
    <script defer src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
    <script defer src="{{ asset('js/cafe.js') }}"></script>
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main-content">Skip to content</a>
<nav class="navbar navbar-expand-md bg-white border-bottom" aria-label="Main navigation">
    <div class="container py-2">
        <a class="navbar-brand brand" href="{{ route('home') }}">Crema & Co.<span class="brand-subtitle">COFFEE & GOOD COMPANY</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navigation" aria-controls="navigation" aria-expanded="false" aria-label="Toggle navigation"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navigation">
            <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
                <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="{{ route('menu') }}">Menu</a></li>
                @auth
                    @if(auth()->user()->role==='customer')<li class="nav-item"><a class="nav-link" href="{{ route('orders.mine') }}">My orders</a></li>@else<li class="nav-item"><a class="nav-link" href="{{ route('counter.orders.index') }}">Counter</a></li><li class="nav-item"><a class="nav-link" href="{{ route('counter.availability') }}">Availability</a></li>@endif
                    <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('profile.edit') }}">My profile</a></li>
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-primary my-2 my-md-0" type="submit">Log out</button></form>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
                    <li class="nav-item"><a class="btn btn-primary my-2 my-md-0" href="{{ route('register') }}">Create account</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>
<main class="container py-5" id="main-content">
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif
    @yield('content')
</main>
<footer class="container py-4 border-top text-secondary small d-flex flex-wrap gap-2 justify-content-between">
    <span>&copy; {{ date('Y') }} Crema & Co.</span><span>Sip through the Crema</span>
</footer>
</body>
</html>
````

## resources/views/menu/_cards.blade.php

````blade
<div class="row g-4">
@forelse($items as $item)
<div class="col-md-6 col-xl-4"><article class="card h-100 {{ $item->effectiveAvailable()?'':'menu-sold-out' }}"><div class="card-body p-4 d-flex flex-column">
<div class="d-flex justify-content-between gap-3 mb-3"><span class="eyebrow mb-0">{{ $item->category }}</span><span class="badge {{ $item->effectiveAvailable()?'text-bg-success':'text-bg-secondary' }}">{{ $item->effectiveAvailable()?'Available':'Sold out' }}</span></div>
<h2 class="h4 brand-heading">{{ $item->name }}</h2><p class="text-secondary">{{ $item->description }}</p>
@if($item->kind==='combo')<p class="small">Includes: {{ $item->components->pluck('name')->join(' + ') }}</p>@endif
<div class="mt-auto"><p class="mb-3"><strong class="fs-5">BDT {{ $item->price }}</strong><span class="small text-secondary"> + {{ $item->vat_rate }}% VAT</span></p><a class="btn btn-outline-primary" href="{{ route('menu.item',$item) }}">View details</a></div>
</div></article></div>
@empty<div class="col"><div class="card p-5 text-center"><h2 class="h4">A fresh menu is on its way.</h2><p class="mb-0 text-secondary">No items match this selection. Try another category.</p></div></div>@endforelse
</div>
````

## resources/views/menu/index.blade.php

````blade
@extends('layouts.app')
@section('title','Our menu')
@section('content')
<section class="hero rounded-4 p-4 p-md-5 mb-4"><p class="eyebrow">FRESHLY MADE. SLOWLY SAVOURED.</p><h1 class="brand-heading display-4">{{ $menu->name }}</h1><p class="lead mb-1">{{ $menu->tagline }}</p><p class="text-secondary mb-0">Explore our drinks and desserts. Prices are in BDT before VAT.</p></section>
<form class="row g-2 mb-4" method="GET" action="{{ route('menu') }}"><div class="col-md-6"><label class="visually-hidden" for="search">Search menu</label><input class="form-control" id="search" name="q" placeholder="Find your next favourite" maxlength="80" value="{{ request('q') }}"></div><div class="col-md-4"><label class="visually-hidden" for="category">Category</label><select class="form-select h-100" id="category" name="category"><option value="">All categories</option>@foreach($categories as $c)<option @selected(request('category')===$c)>{{ $c }}</option>@endforeach</select></div><div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Explore</button></div></form>
<div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><span class="small text-secondary">Availability refreshes every 5 seconds.</span><a href="{{ route('menu.qr') }}">Share our QR menu</a></div>
<div data-live-menu="{{ route('menu.live',request()->only('q','category')) }}">@include('menu._cards')</div>
@endsection
````

## resources/views/menu/qr.blade.php

````blade
@extends('layouts.app')
@section('title','Scan our menu')
@section('content')
<div class="card auth-card mx-auto text-center"><div class="card-body p-4"><p class="eyebrow">GOOD COFFEE, ONE SCAN AWAY</p><h1 class="brand-heading">{{ $menu->name }}</h1><img class="qr-image" src="{{ route('menu.qr.svg') }}" alt="QR code opening the Crema and Co. digital menu"><p class="text-break small">{{ $menu->qr_url }}</p><a class="btn btn-primary" href="{{ route('menu.qr.svg') }}" download>Download QR (SVG)</a><a class="btn btn-outline-primary" href="{{ route('menu') }}">Open menu</a></div></div>
@endsection
````

## resources/views/menu/show.blade.php

````blade
@extends('layouts.app')
@section('title',$item->name)
@section('content')
<a href="{{ route('menu') }}">Back to menu</a><section class="card mt-4"><div class="card-body p-4 p-md-5"><p class="eyebrow">{{ $item->category }}</p><h1 class="brand-heading">{{ $item->name }}</h1><p class="lead text-secondary">{{ $item->description }}</p><p class="fs-4">BDT {{ $item->price }} <small class="text-secondary fs-6">+ {{ $item->vat_rate }}% VAT</small></p>
@if($item->kind==='combo')<h2 class="h5">In this combo</h2><ul>@foreach($item->components as $component)<li>{{ $component->name }}</li>@endforeach</ul>@endif
@if($item->addOns->isNotEmpty())<h2 class="h5 mt-4">Make it yours</h2><ul>@foreach($item->addOns as $a)<li>{{ $a->name }} — BDT {{ $a->extra_price }} {{ $a->is_available?'':'(currently unavailable)' }}</li>@endforeach</ul>@endif
@if($item->effectiveAvailable())<a class="btn btn-primary mt-3" href="{{ route('orders.create',['item'=>$item->id]) }}">Schedule a pickup</a>@else<p class="badge text-bg-secondary">Currently sold out</p>@endif
</div></section>
@if($pairings->isNotEmpty())<h2 class="brand-heading mt-5">A little something on the side</h2><div class="row g-3">@foreach($pairings as $p)<div class="col-md-4"><a class="card p-4 text-decoration-none" href="{{ route('menu.item',$p) }}"><strong>{{ $p->name }}</strong><span>BDT {{ $p->price }} + {{ $p->vat_rate }}% VAT</span></a></div>@endforeach</div>@endif
@endsection
````

## resources/views/orders/_summary.blade.php

````blade
<section class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Item</th><th>Qty</th><th>Base unit price</th><th>VAT rate</th><th>Line total incl. VAT</th></tr></thead><tbody>@foreach($order->items as $line)<tr><td><strong>{{ $line->name }}</strong>@if($line->combo_contents)<small class="d-block">Includes {{ implode(' + ',$line->combo_contents) }}</small>@endif @foreach($line->addOns as $a)<small class="d-block">{{ $a->name }} × {{ $a->quantity }} per item · BDT {{ $a->unit_price }} each</small>@endforeach @if($line->note)<small class="d-block text-secondary">Note: {{ $line->note }}</small>@endif</td><td>{{ $line->quantity }}</td><td>{{ $line->unit_price }}</td><td>{{ $line->vat_rate }}%</td><td>{{ $line->line_total }}</td></tr>@endforeach</tbody></table></div><div class="card-body"><dl class="row mb-0"><dt class="col-7">Subtotal before VAT</dt><dd class="col-5 text-end">BDT {{ $order->subtotal }}</dd><dt class="col-7">Discount{{ $order->promotion_name?' · '.$order->promotion_name:'' }}</dt><dd class="col-5 text-end">BDT {{ $order->discount_amount }}</dd><dt class="col-7">VAT after discount</dt><dd class="col-5 text-end">BDT {{ $order->vat_amount }}</dd><dt class="col-7 fs-5">Total</dt><dd class="col-5 text-end fs-5 fw-bold">BDT {{ $order->total }}</dd></dl></div></section>
````

## resources/views/orders/form.blade.php

````blade
@extends('layouts.app')
@section('title',$order->exists?'Edit order':($staff?'Counter order':'Schedule pickup'))
@section('content')
<p class="eyebrow">{{ $staff?'CREMA COUNTER':'YOUR NEXT CREMA MOMENT' }}</p><h1>{{ $order->exists?'Edit '.$order->number:($staff?'New counter order':'Schedule a pickup') }}</h1><p class="text-secondary">Prices exclude VAT. Add-ons are selected per drink; their quantities repeat for every item on that line.</p><x-form-errors />
<form id="order-builder" method="POST" action="{{ $order->exists?route('counter.orders.update',$order):route($staff?'counter.orders.store':'orders.store') }}" data-quote-url="{{ route('orders.quote') }}">@csrf @if($order->exists)@method('PATCH')@endif<input type="hidden" name="submission_key" value="{{ old('submission_key',$submissionKey) }}">
<div class="row g-4"><div class="col-xl-8"><div id="order-lines"></div><button type="button" class="btn btn-outline-primary" id="add-order-line">Add another item</button><noscript><p class="alert alert-warning">Enable JavaScript to build and customize an order.</p></noscript></div><div class="col-xl-4"><div class="card p-4 sticky-order"><h2 class="h5">Order details</h2>
@if($staff)<label class="form-label" for="customer">Customer account (optional)</label><select class="form-select mb-3" name="customer_id" id="customer"><option value="">Walk-in customer</option>@foreach($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id',$order->customer_id)==$c->id)>{{ $c->name }} ({{ $c->email }})</option>@endforeach</select><x-form-input name="customer_name" label="Customer name (optional)" :value="$order->customer_name" maxlength="100" /><x-form-input name="customer_phone" label="Phone (optional)" :value="$order->customer_phone" maxlength="25" /><label class="form-label" for="order-type">Order type</label><select class="form-select mb-3" id="order-type" name="order_type"><option value="counter" @selected(old('order_type',$order->order_type)==='counter')>Counter order</option><option value="pickup" @selected(old('order_type',$order->order_type)==='pickup')>Scheduled pickup</option></select>@else<input type="hidden" name="order_type" value="pickup">@endif
<x-form-input name="pickup_at" label="Pickup time (Dhaka time; for scheduled orders)" type="datetime-local" :value="$order->pickup_at?->format('Y-m-d\TH:i')" help="Choose 15 minutes to 7 days ahead. Counter orders ignore this field." />
<x-form-input name="coupon_code" label="Coupon code (optional)" :value="$order->coupon_code" maxlength="30" help="Without a coupon, the best eligible happy hour applies automatically." />
<button type="button" class="btn btn-outline-primary mb-3" id="quote-order">Calculate total</button><div id="quote-output" class="small mb-3" role="status">Totals are calculated on the server and checked again when submitted.</div><button class="btn btn-primary w-100" type="submit">{{ $order->exists?'Save order changes':'Place order' }}</button><p class="small text-secondary mt-3 mb-0">Pay at the counter. Coupon uses are reserved when an order is placed and released if an unpaid order is cancelled.</p></div></div></div>
</form>
<script type="application/json" id="order-catalog">@json($catalog)</script><script type="application/json" id="order-initial">@json(old('items',$initialLines))</script>
@endsection
````

## resources/views/orders/index.blade.php

````blade
@extends('layouts.app')
@section('title',$staff?'Order board':'My orders')
@section('content')
<div class="d-flex justify-content-between gap-3 flex-wrap mb-4"><h1>{{ $staff?'Counter order board':'My orders' }}</h1><a class="btn btn-primary" href="{{ route($staff?'counter.orders.create':'orders.create') }}">{{ $staff?'New order':'Schedule pickup' }}</a></div>
@if($staff)<form method="GET" class="d-flex gap-2 mb-4"><label class="visually-hidden" for="status-filter">Filter status</label><select class="form-select w-auto" id="status-filter" name="status"><option value="">All statuses</option>@foreach(\App\Models\Order::STATUSES as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>@endforeach</select><button class="btn btn-outline-primary">Filter / refresh</button></form>@endif
<div class="card table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Order</th><th>Type / pickup</th><th>Status</th><th>Payment</th><th>Total</th><th></th></tr></thead><tbody>@forelse($orders as $o)<tr><td>{{ $o->number }}</td><td>{{ ucfirst($o->order_type) }}<small class="d-block">{{ $o->pickup_at?->format('d M H:i') }}</small></td><td><span class="badge status-{{ $o->status }}">{{ ucfirst($o->status) }}</span></td><td>{{ ucfirst($o->payment_status) }}</td><td>BDT {{ $o->total }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route($staff?'counter.orders.show':'orders.show',$o) }}">Open</a></td></tr>@empty<tr><td colspan="6" class="p-4 text-center">No orders yet.</td></tr>@endforelse</tbody></table></div><div class="mt-3">{{ $orders->links() }}</div>
@endsection
````

## resources/views/orders/show.blade.php

````blade
@extends('layouts.app')
@section('title',$order->number)
@section('content')
<p class="eyebrow">{{ $order->order_type==='pickup'?'SCHEDULED PICKUP':'COUNTER ORDER' }}</p><h1>{{ $order->number }}</h1><p>Status: <strong>{{ ucfirst($order->status) }}</strong> · Payment: <strong>{{ ucfirst($order->payment_status) }}</strong>@if($order->pickup_at) · Pickup {{ $order->pickup_at->format('d M Y H:i') }} (Dhaka)@endif</p><x-form-errors />
<div class="row g-4"><div class="col-lg-8">@include('orders._summary')<div class="card p-4 mt-4"><h2 class="h5">Live tracking link</h2><a class="text-break" href="{{ route('orders.track',$order->tracking_token) }}">{{ route('orders.track',$order->tracking_token) }}</a><small class="text-secondary mt-2">Keep this link private; anyone with it can view this order's items and progress.</small></div></div><div class="col-lg-4"><div class="card p-4"><h2 class="h5">{{ $staff?'Counter actions':'Your pickup' }}</h2>
@if($staff)<p>{{ $order->customer_name?:'Walk-in customer' }}<br>{{ $order->customer_phone }}</p>
@if($order->status==='pending'&&$order->payment_status==='unpaid')<a class="btn btn-outline-primary mb-3" href="{{ route('counter.orders.edit',$order) }}">Edit items / pickup</a>@endif
@if(in_array($order->status,['pending','preparing','ready']))<form method="POST" action="{{ route('counter.orders.status',$order) }}" class="mb-3">@csrf @method('PATCH')<label for="next-status" class="form-label">Next status</label><select class="form-select mb-2" name="status" id="next-status">@if($order->status==='pending')<option value="preparing">Preparing</option>@elseif($order->status==='preparing')<option value="ready">Ready</option>@else<option value="completed">Completed (payment required)</option>@endif @if($order->payment_status==='unpaid')<option value="cancelled">Cancel unpaid order</option>@endif</select><button class="btn btn-primary">Update status</button></form>@endif
@if($order->payment_status==='unpaid'&&$order->status!=='cancelled')<hr><h3 class="h6">Record payment received</h3><form method="POST" action="{{ route('counter.orders.payment',$order) }}">@csrf<label class="form-label" for="payment-method">Method</label><select class="form-select mb-3" name="payment_method" id="payment-method"><option value="cash">Cash</option><option value="card">Card</option><option value="mobile">Mobile payment</option></select><x-form-input name="tendered_amount" label="Cash received (BDT; cash only)" type="number" min="0" max="100000000" step="0.01" /><button class="btn btn-outline-primary">Confirm received payment</button><p class="small text-secondary mt-2">Records a payment already received; does not charge a card or mobile account.</p></form>@endif
@else<p>Please collect your order at the selected time. Pay at the counter.</p>@if($order->status==='pending'&&$order->payment_status==='unpaid')<form method="POST" action="{{ route('orders.cancel',$order) }}">@csrf @method('PATCH')<button class="btn btn-outline-danger">Cancel this pre-order</button></form>@endif @endif
@if($order->payment_status==='paid')<p class="mt-3 mb-1">Method: {{ $order->payment_method }}</p><p class="mb-1">Received: BDT {{ $order->tendered_amount }}</p><p>Change: BDT {{ $order->change_amount }}</p>@endif
</div></div></div>
@endsection
````

## resources/views/orders/track.blade.php

````blade
@extends('layouts.app')
@section('title','Track '.$order->number)
@section('content')
<section class="hero rounded-4 p-4 mb-4" data-order-live="{{ route('orders.live',$order->tracking_token) }}"><p class="eyebrow">A LITTLE CLOSER TO YOUR COFFEE</p><h1 class="brand-heading">{{ $order->number }}</h1><p class="fs-4">Status: <strong id="tracking-status">{{ ucfirst($order->status) }}</strong></p><p>Payment: <span id="tracking-payment">{{ ucfirst($order->payment_status) }}</span>@if($order->pickup_at) · Pickup {{ $order->pickup_at->format('d M Y H:i') }} (Dhaka)@endif</p><p class="small mb-0" id="tracking-refresh">Updates automatically every 5 seconds.</p></section>
@include('orders._summary')
@endsection
````

## resources/views/profile/edit.blade.php

````blade
@extends('layouts.app')
@section('title', 'My profile')
@section('content')
<p class="eyebrow">YOUR ACCOUNT</p><h1 class="mb-4">My profile</h1>
<div class="row g-4 align-items-start">
    <div class="col-lg-7"><section class="card"><div class="card-body p-4">
        <h2 class="h4">Personal details</h2><p class="text-secondary">Keep your details up to date.</p>
        <x-form-errors bag="profile" />
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf @method('PATCH')
            <x-form-input name="name" label="Full name" :value="$user->name" bag="profile" autocomplete="name" maxlength="100" required />
            <x-form-input name="email" label="Email address" type="email" :value="$user->email" bag="profile" autocomplete="email" maxlength="254" required />
            <x-form-input name="phone" label="Phone number (optional)" type="tel" :value="$user->phone" bag="profile" autocomplete="tel" maxlength="25" />
            <x-form-input name="current_password" id="profile_current_password" label="Current password" type="password" bag="profile" autocomplete="current-password" help="Required only when changing your email. A new email must be verified." />
            <button class="btn btn-primary" type="submit">Save profile</button>
        </form>
    </div></section></div>
    <div class="col-lg-5"><section class="card"><div class="card-body p-4">
        <h2 class="h4">Change password</h2><p class="text-secondary">You will need to log in again after changing it.</p>
        <x-form-errors bag="password" />
        <form method="POST" action="{{ route('password.update') }}">
            @csrf @method('PUT')
            <x-form-input name="current_password" id="password_current_password" label="Current password" type="password" bag="password" autocomplete="current-password" required />
            <x-form-input name="password" label="New password" type="password" bag="password" autocomplete="new-password" minlength="8" required help="At least 8 characters, including a letter and a number. Maximum 72 bytes." />
            <x-form-input name="password_confirmation" label="Confirm new password" type="password" bag="password" autocomplete="new-password" required />
            <button class="btn btn-outline-primary" type="submit">Change password</button>
        </form>
    </div></section></div>
</div>
@endsection
````

## routes/cafe.php

````php
<?php

use App\Http\Controllers\Admin\AddOnController;
use App\Http\Controllers\Admin\MenuItemController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/menu/live', [MenuController::class, 'live'])->middleware('throttle:120,1')->name('menu.live');
Route::get('/menu/qr', [MenuController::class, 'qr'])->name('menu.qr');
Route::get('/menu/qr.svg', [MenuController::class, 'svg'])->name('menu.qr.svg');
Route::get('/menu/items/{menuItem}', [MenuController::class, 'show'])->name('menu.item');
Route::get('/track/{token}', [OrderController::class, 'track'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:120,1')->name('orders.track');
Route::get('/track/{token}/live', [OrderController::class, 'live'])->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:120,1')->name('orders.live');

Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {
    Route::post('/orders/quote', [OrderController::class, 'quote'])->middleware('throttle:60,1')->name('orders.quote');
    Route::middleware('role:customer')->group(function () {
        Route::get('/my/orders', [OrderController::class, 'mine'])->name('orders.mine');
        Route::get('/preorders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/preorders', [OrderController::class, 'store'])->middleware('throttle:20,1')->name('orders.store');
        Route::get('/my/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/my/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    });
    Route::middleware('role:staff,admin')->prefix('counter')->name('counter.')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:30,1')->name('orders.store');
        Route::get('/orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
        Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
        Route::post('/orders/{order}/payment', [OrderController::class, 'payment'])->name('orders.payment');
        Route::get('/availability', [MenuItemController::class, 'index'])->name('availability');
        Route::patch('/availability/{menuItem}', [MenuItemController::class, 'availability'])->name('availability.update');
    });
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/menu/settings', [MenuItemController::class, 'settings'])->name('menu.settings');
        Route::patch('/menu/settings', [MenuItemController::class, 'saveSettings'])->name('menu.settings.update');
        Route::get('/menu', [MenuItemController::class, 'index'])->name('menu.index');
        Route::get('/menu/create', [MenuItemController::class, 'create'])->name('menu.create');
        Route::post('/menu', [MenuItemController::class, 'store'])->name('menu.store');
        Route::get('/menu/{menuItem}/edit', [MenuItemController::class, 'edit'])->name('menu.edit');
        Route::patch('/menu/{menuItem}', [MenuItemController::class, 'update'])->name('menu.update');
        Route::get('/addons', [AddOnController::class, 'index'])->name('addons.index');
        Route::post('/addons', [AddOnController::class, 'store'])->name('addons.store');
        Route::patch('/addons/{addOn}', [AddOnController::class, 'update'])->name('addons.update');
        Route::get('/promotions', [PromotionController::class, 'index'])->name('promotions.index');
        Route::get('/promotions/create', [PromotionController::class, 'create'])->name('promotions.create');
        Route::post('/promotions', [PromotionController::class, 'store'])->name('promotions.store');
        Route::get('/promotions/{promotion}/edit', [PromotionController::class, 'edit'])->name('promotions.edit');
        Route::patch('/promotions/{promotion}', [PromotionController::class, 'update'])->name('promotions.update');
    });
});
````

## routes/console.php

````php
<?php

// Application commands are discovered in app/Console/Commands.
````

## routes/web.php

````php
<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:30,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])
        ->middleware('throttle:5,1')->name('password.store');
});

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:3,1')->name('verification.send');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])
        ->middleware('throttle:10,1')->name('profile.update');
    Route::put('/password', [ProfileController::class, 'password'])
        ->middleware('throttle:5,1')->name('password.update');

    Route::middleware('verified')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
            ->middleware('role:admin')->name('admin.dashboard');
        Route::get('/staff/dashboard', [DashboardController::class, 'staff'])
            ->middleware('role:staff,admin')->name('staff.dashboard');
        Route::get('/customer/dashboard', [DashboardController::class, 'customer'])
            ->middleware('role:customer')->name('customer.dashboard');
    });
});

require __DIR__.'/cafe.php';
````

## tests/CafeTestCase.php

````php
<?php

namespace Tests;

use App\Models\AddOn;
use App\Models\Combo;
use App\Models\Coupon;
use App\Models\DigitalMenu;
use App\Models\HappyHour;
use App\Models\MenuItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

abstract class CafeTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-10 12:00:00', 'Asia/Dhaka'));
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    protected function staff(string $role = 'staff'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    protected function product(array $data = []): MenuItem
    {
        return MenuItem::create(array_merge(['digital_menu_id' => DigitalMenu::current()->id, 'kind' => 'regular', 'name' => 'Coffee '.Str::random(5), 'category' => 'Hot Drinks', 'price' => '100.00', 'vat_rate' => '5.00', 'is_available' => true], $data));
    }

    protected function extra(array $data = []): AddOn
    {
        return AddOn::create(array_merge(['name' => 'Extra shot', 'extra_price' => '20.00', 'is_available' => true], $data));
    }

    protected function combo(MenuItem $a, MenuItem $b): Combo
    {
        $c = Combo::create(['digital_menu_id' => DigitalMenu::current()->id, 'name' => 'Coffee and dessert', 'category' => 'Combos', 'price' => '250.00', 'vat_rate' => '5.00', 'is_available' => true]);
        $c->components()->sync([$a->id, $b->id]);

        return $c;
    }

    protected function coupon(array $data = []): Coupon
    {
        return Coupon::create(array_merge(['name' => 'Ten off', 'code' => 'SAVE10', 'discount_percent' => '10.00', 'minimum_spend' => '0.00', 'usage_limit' => 10, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_enabled' => true], $data));
    }

    protected function happy(array $data = []): HappyHour
    {
        return HappyHour::create(array_merge(['name' => 'Happy hour', 'discount_percent' => '15.00', 'minimum_spend' => '0.00', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour(), 'is_enabled' => true], $data));
    }

    protected function payload(MenuItem $item, array $changes = []): array
    {
        return array_replace(['submission_key' => (string) Str::uuid(), 'order_type' => 'counter', 'items' => [['menu_item_id' => $item->id, 'quantity' => 1, 'addons' => []]]], $changes);
    }
}
````

## tests/Feature/AuthenticationTest.php

````php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function registration(array $changes = []): array
    {
        return array_replace([
            'name' => 'Crema Customer', 'email' => 'customer@example.test', 'phone' => '01712345678',
            'password' => 'Coffee123!', 'password_confirmation' => 'Coffee123!',
        ], $changes);
    }

    public static function publicPages(): array
    {
        return [['/'], ['/login'], ['/register'], ['/forgot-password'], ['/reset-password/example?email=customer@example.test']];
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_render(string $path): void
    {
        $this->get($path)->assertOk()->assertSee('Crema');
    }

    public function test_customer_registration_hashes_password_and_sends_verification(): void
    {
        Notification::fake();
        $this->post('/register', $this->registration(['email' => 'CUSTOMER@EXAMPLE.TEST']))
            ->assertSessionHasNoErrors()->assertRedirect(route('verification.notice'));
        $user = User::firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('customer@example.test', $user->email);
        $this->assertTrue(Hash::check('Coffee123!', $user->password));
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public static function invalidRegistrations(): array
    {
        return [
            'role injection' => [['role' => 'admin'], 'role'],
            'verification injection' => [['email_verified_at' => '2026-11-11'], 'email_verified_at'],
            'missing name' => [['name' => ''], 'name'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'invalid phone' => [['phone' => 'abcdefgh'], 'phone'],
            'weak password' => [['password' => 'abcdefgh', 'password_confirmation' => 'abcdefgh'], 'password'],
            'short password' => [['password' => 'abc12', 'password_confirmation' => 'abc12'], 'password'],
            'mismatch' => [['password_confirmation' => 'Other1234'], 'password'],
            'bcrypt byte limit' => [['password' => str_repeat('é', 36).'A1', 'password_confirmation' => str_repeat('é', 36).'A1'], 'password'],
        ];
    }

    #[DataProvider('invalidRegistrations')]
    public function test_invalid_registration_is_rejected(array $changes, string $field): void
    {
        Notification::fake();
        $this->post('/register', $this->registration($changes))->assertSessionHasErrors($field);
        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_duplicate_email_is_case_insensitive(): void
    {
        User::factory()->create(['email' => 'customer@example.test']);
        $this->post('/register', $this->registration(['email' => 'CUSTOMER@EXAMPLE.TEST']))->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_correct_credentials_log_in_and_remember_me_sets_cookie(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $this->post('/login', ['email' => strtoupper($user->email), 'password' => 'Coffee123!', 'remember' => '1'])
            ->assertRedirect(route('dashboard'))->assertSessionHasNoErrors()
            ->assertCookie(auth()->guard()->getRecallerName());
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_does_not_log_in(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'Wrong123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_five_failed_attempts_block_even_a_correct_password_temporarily(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'Wrong123!'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'Coffee123!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $user->email, 'password' => 'Coffee123!'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_is_post_only_and_protected_pages_require_login_afterwards(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/logout')->assertStatus(405);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/profile')->assertRedirect(route('login'));
    }

    public function test_unverified_account_cannot_open_a_dashboard(): void
    {
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->get('/customer/dashboard')->assertRedirect(route('verification.notice'));
        $this->get('/email/verify')->assertOk();
        $this->get('/profile')->assertOk();
    }

    public function test_signed_email_link_verifies_the_logged_in_account(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_invalid_or_expired_verification_signatures_are_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertForbidden();
        $this->get('/email/verify/'.$user->id.'/'.sha1($user->email))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_account_cannot_verify_a_different_users_email(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), ['id' => $other->id, 'hash' => sha1($other->email)]);
        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertNull($other->fresh()->email_verified_at);
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->post('/email/verification-notification')->assertSessionHas('status');
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_csrf_token_is_required_outside_the_test_bypass(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        $this->post('/register', $this->registration())->assertStatus(419);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_regenerates_the_session_id(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $this->withSession(['example' => 'value']);
        $oldSessionId = session()->getId();
        $this->post('/login', ['email' => $user->email, 'password' => 'Coffee123!'])
            ->assertRedirect(route('dashboard'));
        $this->assertNotSame($oldSessionId, session()->getId());
    }

    public function test_verification_resend_is_rate_limited(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->actingAs($user);
        for ($i = 0; $i < 3; $i++) {
            $this->post('/email/verification-notification')->assertRedirect();
        }
        $this->post('/email/verification-notification')->assertStatus(429);
    }
}
````

## tests/Feature/CafeAccessTest.php

````php
<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CafeTestCase;

class CafeAccessTest extends CafeTestCase
{
    public static function restricted(): array
    {
        return [['customer', '/admin/menu'], ['customer', '/admin/promotions'], ['customer', '/admin/addons'], ['customer', '/counter/orders'], ['customer', '/counter/availability'], ['staff', '/admin/menu'], ['staff', '/admin/promotions'], ['staff', '/admin/addons'], ['admin', '/preorders/create'], ['staff', '/preorders/create']];
    }

    #[DataProvider('restricted')]
    public function test_wrong_role_cannot_open_workspaces(string $role, string $path): void
    {
        $this->actingAs($this->staff($role))->get($path)->assertForbidden();
    }

    public function test_guests_and_unverified_users_cannot_order(): void
    {
        $item = $this->product();
        $data = $this->payload($item);
        $this->post('/counter/orders', $data)->assertRedirect(route('login'));
        $user = $this->staff();
        $user->email_verified_at = null;
        $user->save();
        $this->actingAs($user)->post('/counter/orders', $data)->assertRedirect(route('verification.notice'));
    }

    public function test_staff_cannot_change_price_or_promotion_by_posting_directly(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff())->patch('/admin/menu/'.$item->id, ['price' => '0.01'])->assertForbidden();
        $this->post('/admin/promotions', [])->assertForbidden();
        $this->assertSame('100.00', $item->fresh()->price);
    }

    public function test_public_menu_escapes_product_names_and_notes(): void
    {
        $this->product(['name' => '<script>alert(1)</script>']);
        $this->get('/menu')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }
}
````

## tests/Feature/CreateCafeUserTest.php

````php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CreateCafeUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_trusted_command_creates_admin_without_default_passwords(): void
    {
        Notification::fake();
        $this->artisan('cafe:create-user', ['--role' => 'admin'])
            ->expectsQuestion('Full name', 'Cafe Owner')
            ->expectsQuestion('Email address', 'OWNER@EXAMPLE.TEST')
            ->expectsQuestion('Password (8+ characters, including a letter and a number)', 'OwnerCoffee123!')
            ->expectsQuestion('Confirm password', 'OwnerCoffee123!')
            ->assertExitCode(0);
        $user = User::firstOrFail();
        $this->assertSame('admin', $user->role);
        $this->assertSame('owner@example.test', $user->email);
        $this->assertTrue(Hash::check('OwnerCoffee123!', $user->password));
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
````

## tests/Feature/MenuFeaturesTest.php

````php
<?php

namespace Tests\Feature;

use App\Models\Combo;
use App\Models\MenuItem;
use App\Services\QrCode;
use Tests\CafeTestCase;

class MenuFeaturesTest extends CafeTestCase
{
    public function test_public_menu_details_filters_and_brand(): void
    {
        $coffee = $this->product(['name' => 'Crema Latte']);
        $dessert = $this->product(['name' => 'Brownie', 'category' => 'Desserts']);
        $coffee->pairings()->attach($dessert);
        $this->get('/menu')->assertOk()->assertSee('Crema &amp; Co.', false)->assertSee('Crema Latte')->assertSee('Brownie');
        $this->get('/menu?category=Desserts')->assertSee('Brownie')->assertDontSee('Crema Latte');
        $this->get('/menu?q=Latte')->assertSee('Crema Latte')->assertDontSee('Brownie');
        $this->get('/menu/items/'.$coffee->id)->assertOk()->assertSee('Brownie')->assertSee('Schedule a pickup');
    }

    public function test_staff_can_toggle_availability_and_live_menu_updates(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff())->patch('/counter/availability/'.$item->id, ['is_available' => 0])->assertRedirect();
        $this->assertFalse($item->fresh()->is_available);
        $this->get('/menu/live')->assertOk()->assertJsonStructure(['html', 'checked_at'])->assertSee('Sold out');
        $this->get('/menu/items/'.$item->id)->assertSee('Currently sold out');
    }

    public function test_component_unavailability_also_disables_combo(): void
    {
        $a = $this->product();
        $b = $this->product(['category' => 'Desserts']);
        $c = $this->combo($a, $b);
        $this->assertTrue($c->fresh()->effectiveAvailable());
        $b->setAvailability(false);
        $this->assertFalse($c->fresh()->effectiveAvailable());
        $this->get('/menu/items/'.$c->id)->assertSee('Currently sold out');
        $b->setAvailability(true);
        $this->assertTrue($c->fresh()->effectiveAvailable());
    }

    public function test_admin_can_create_item_with_pricing_addons_and_pairings(): void
    {
        $addon = $this->extra();
        $dessert = $this->product(['category' => 'Desserts']);
        $this->actingAs($this->staff('admin'))->post('/admin/menu', ['kind' => 'regular', 'name' => 'New Latte', 'category' => 'Hot Drinks', 'price' => '255.50', 'vat_rate' => '7.50', 'is_available' => 1, 'addon_ids' => [$addon->id], 'pairing_ids' => [$dessert->id]])->assertRedirect(route('admin.menu.index'))->assertSessionHasNoErrors();
        $item = MenuItem::where('name', 'New Latte')->firstOrFail();
        $this->assertSame('255.50', $item->price);
        $this->assertSame('7.50', $item->vat_rate);
        $this->assertCount(1, $item->addOns);
        $this->assertCount(1, $item->suggestPairing());
    }

    public function test_negative_prices_and_overprecision_are_rejected(): void
    {
        $this->actingAs($this->staff('admin'));
        foreach (['-1', '5.555'] as $price) {
            $this->post('/admin/menu', ['kind' => 'regular', 'name' => 'Bad price', 'category' => 'Hot Drinks', 'price' => $price, 'vat_rate' => 5, 'is_available' => 1])->assertSessionHasErrors('price');
        }
        $this->assertDatabaseMissing('menu_items', ['name' => 'Bad price']);
    }

    public function test_combo_requires_two_distinct_ordinary_items(): void
    {
        $a = $this->product();
        $b = $this->product();
        $c = $this->combo($a, $b);
        $this->actingAs($this->staff('admin'));
        $base = ['kind' => 'combo', 'name' => 'Bad combo', 'category' => 'Combos', 'price' => '250', 'vat_rate' => '5', 'is_available' => 1];
        $this->post('/admin/menu', $base + ['component_ids' => [$a->id]])->assertSessionHasErrors('component_ids');
        $this->post('/admin/menu', $base + ['component_ids' => [$a->id, $a->id]])->assertSessionHasErrors();
        $this->post('/admin/menu', $base + ['component_ids' => [$a->id, $c->id]])->assertSessionHasErrors();
        $this->post('/admin/menu', array_replace($base, ['name' => 'Valid combo', 'component_ids' => [$a->id, $b->id]]))->assertRedirect(route('admin.menu.index'))->assertSessionHasNoErrors();
        $this->assertInstanceOf(MenuItem::class, Combo::where('name', 'Valid combo')->firstOrFail());
    }

    public function test_brand_update_changes_public_menu_and_qr_text(): void
    {
        $this->actingAs($this->staff('admin'))->patch('/admin/menu/settings', ['name' => 'Crema & Friends', 'tagline' => 'Freshly brewed'])->assertSessionHasNoErrors();
        $this->get('/menu')->assertSee('Freshly brewed');
        $this->get('/menu/qr.svg')->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('Crema &amp; Friends', false);
    }

    public function test_qr_matrix_has_correct_size_quiet_zone_and_finders(): void
    {
        $q = new QrCode;
        $m = $q->matrix('http://127.0.0.1:8000/menu');
        $this->assertCount(37, $m);
        $this->assertCount(37, $m[0]);
        $this->assertTrue($m[0][0]);
        $this->assertTrue($m[3][3]);
        $this->assertFalse($m[1][1]);
        $this->assertStringContainsString('viewBox="0 0 450 525"', $q->svg('https://crema.test/menu', 'Crema & Co.'));
        $this->get('/menu/qr')->assertOk();
    }

    public function test_qr_rejects_overlong_urls(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new QrCode)->matrix(str_repeat('a', 107));
    }

    public function test_unused_features_are_not_exposed_as_completed_routes(): void
    {
        foreach (['/inventory', '/loyalty', '/reports', '/suppliers'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_demo_seed_does_not_overwrite_existing_catalog(): void
    {
        $this->artisan('cafe:demo')->assertExitCode(0);
        $count = MenuItem::count();
        $this->artisan('cafe:demo')->assertExitCode(1);
        $this->assertSame($count, MenuItem::count());
    }

    public function test_unpublished_item_cannot_be_viewed(): void
    {
        $item = $this->product(['digital_menu_id' => null]);
        $this->get('/menu/items/'.$item->id)->assertNotFound();
    }

    public function test_unlisted_dessert_is_not_suggested_as_a_pairing(): void
    {
        $coffee = $this->product();
        $dessert = $this->product(['category' => 'Desserts', 'digital_menu_id' => null]);
        $coffee->pairings()->attach($dessert);
        $this->assertCount(0, $coffee->suggestPairing());
    }

    public function test_qr_endpoint_returns_validation_error_for_overlong_menu_url(): void
    {
        config(['app.url' => 'https://'.str_repeat('a', 110).'.test']);
        $this->get('/menu/qr.svg')->assertUnprocessable();
    }
}
````

## tests/Feature/OrderFeaturesTest.php

````php
<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderService;
use Tests\CafeTestCase;

class OrderFeaturesTest extends CafeTestCase
{
    public function test_staff_creates_walkin_order_with_private_tracking_token(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff())->post('/counter/orders', $this->payload($item))->assertSessionHasNoErrors()->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertNull($order->customer_id);
        $this->assertSame('105.00', $order->total);
        $this->assertCount(1, $order->items);
        $this->assertSame(48, strlen($order->tracking_token));
        $this->get('/counter/orders/'.$order->id)->assertOk()->assertSee($order->number);
    }

    public function test_repeated_submission_creates_one_order_and_uses_coupon_once(): void
    {
        $coupon = $this->coupon();
        $item = $this->product();
        $data = $this->payload($item, ['coupon_code' => $coupon->code]);
        $this->actingAs($this->staff());
        $this->post('/counter/orders', $data)->assertRedirect();
        $this->post('/counter/orders', $data)->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(1, $coupon->fresh()->times_used);
    }

    public function test_another_actor_cannot_reuse_an_existing_submission_key(): void
    {
        $item = $this->product();
        $data = $this->payload($item);
        $this->actingAs($this->staff())->post('/counter/orders', $data)->assertRedirect();
        $this->actingAs($this->staff())->post('/counter/orders', $data)->assertForbidden();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_status_progress_payment_and_completion(): void
    {
        $order = app(OrderService::class)->create($this->payload($this->product()), $this->staff());
        $this->actingAs($this->staff());
        $this->patchJson('/counter/orders/'.$order->id.'/status', ['status' => 'completed'])->assertUnprocessable();
        foreach (['preparing', 'ready'] as $s) {
            $this->patch('/counter/orders/'.$order->id.'/status', ['status' => $s])->assertSessionHasNoErrors();
        }
        $this->patchJson('/counter/orders/'.$order->id.'/status', ['status' => 'completed'])->assertUnprocessable();
        $this->post('/counter/orders/'.$order->id.'/payment', ['payment_method' => 'cash', 'tendered_amount' => '200'])->assertSessionHasNoErrors();
        $this->assertSame('95.00', $order->fresh()->change_amount);
        $this->patch('/counter/orders/'.$order->id.'/status', ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', $order->fresh()->status);
        $this->patchJson('/counter/orders/'.$order->id.'/status', ['status' => 'preparing'])->assertUnprocessable();
    }

    public function test_insufficient_cash_and_duplicate_payment_are_rejected(): void
    {
        $o = app(OrderService::class)->create($this->payload($this->product()), $this->staff());
        $this->actingAs($this->staff());
        $this->postJson('/counter/orders/'.$o->id.'/payment', ['payment_method' => 'cash', 'tendered_amount' => '1'])->assertUnprocessable();
        $this->assertSame('unpaid', $o->fresh()->payment_status);
        $this->post('/counter/orders/'.$o->id.'/payment', ['payment_method' => 'card'])->assertSessionHasNoErrors();
        $this->postJson('/counter/orders/'.$o->id.'/payment', ['payment_method' => 'card'])->assertUnprocessable();
        $this->patchJson('/counter/orders/'.$o->id.'/status', ['status' => 'cancelled'])->assertUnprocessable();
    }

    public function test_unpaid_cancellation_releases_coupon_exactly_once(): void
    {
        $p = $this->coupon();
        $o = app(OrderService::class)->create($this->payload($this->product(), ['coupon_code' => $p->code]), $this->staff());
        $this->assertSame(1, $p->fresh()->times_used);
        $this->actingAs($this->staff());
        $this->patch('/counter/orders/'.$o->id.'/status', ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->assertSame(0, $p->fresh()->times_used);
        $this->patchJson('/counter/orders/'.$o->id.'/status', ['status' => 'cancelled'])->assertUnprocessable();
        $this->assertSame(0, $p->fresh()->times_used);
    }

    public function test_pending_order_edit_recalculates_current_prices_and_replaces_lines(): void
    {
        $item = $this->product();
        $o = app(OrderService::class)->create($this->payload($item), $this->staff());
        $item->updatePrice('200.00', '5.00');
        $this->actingAs($this->staff())->patch('/counter/orders/'.$o->id, $this->payload($item, ['items' => [['menu_item_id' => $item->id, 'quantity' => 2]]]))->assertSessionHasNoErrors();
        $this->assertSame('420.00', $o->fresh()->total);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_edit_failure_rolls_back_coupon_and_original_order(): void
    {
        $p = $this->coupon(['usage_limit' => 1]);
        $item = $this->product();
        $o = app(OrderService::class)->create($this->payload($item, ['coupon_code' => $p->code]), $this->staff());
        $item->setAvailability(false);
        $this->actingAs($this->staff())->patchJson('/counter/orders/'.$o->id, $this->payload($item, ['coupon_code' => $p->code]))->assertUnprocessable();
        $this->assertSame(1, $p->fresh()->times_used);
        $this->assertSame('94.50', $o->fresh()->total);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_preparing_order_cannot_be_edited(): void
    {
        $item = $this->product();
        $o = app(OrderService::class)->create($this->payload($item), $this->staff());
        $o->updateStatus('preparing');
        $this->actingAs($this->staff())->patchJson('/counter/orders/'.$o->id, $this->payload($item))->assertUnprocessable();
    }

    public function test_tracking_does_not_expose_customer_contact_or_internal_ids(): void
    {
        $o = app(OrderService::class)->create($this->payload($this->product(), ['customer_name' => 'Private Person', 'customer_phone' => '01712345678']), $this->staff());
        $this->get('/track/'.$o->tracking_token)->assertOk()->assertDontSee('Private Person')->assertDontSee('01712345678');
        $r = $this->getJson('/track/'.$o->tracking_token.'/live')->assertOk()->assertJsonPath('status', 'pending');
        $this->assertArrayNotHasKey('customer_id', $r->json());
        $this->get('/track/'.str_repeat('x', 48))->assertNotFound();
    }

    public function test_new_staff_pages_render(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff());
        foreach (['/counter/orders', '/counter/orders/create', '/counter/availability'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_new_admin_pages_render(): void
    {
        $item = $this->product();
        $p = $this->coupon();
        $this->actingAs($this->staff('admin'));
        foreach (['/admin/menu', '/admin/menu/create', '/admin/menu/create?kind=combo', '/admin/menu/'.$item->id.'/edit', '/admin/menu/settings', '/admin/addons', '/admin/promotions', '/admin/promotions/create?kind=happy_hour', '/admin/promotions/'.$p->id.'/edit'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
````

## tests/Feature/PasswordRecoveryTest.php

````php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_and_response_does_not_reveal_account_existence(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $knownMessage = session('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $this->post('/forgot-password', ['email' => 'unknown@example.test'])->assertSessionHas('status', $knownMessage);
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_valid_token_resets_password_and_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!'];
        $this->post('/reset-password', $data)->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('NewCoffee123!', $user->fresh()->password));
        $this->assertDatabaseCount('password_reset_tokens', 0);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_invalid_and_expired_tokens_cannot_reset_password(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $data = ['token' => 'invalid', 'email' => $user->email, 'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!'];
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $data['token'] = Password::createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('Coffee123!', $user->fresh()->password));
    }

    public function test_reset_removes_database_sessions_for_that_user_only(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $other = User::factory()->create();
        foreach (['target' => $user, 'other' => $other] as $id => $account) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $account->id, 'payload' => '', 'last_activity' => time()]);
        }
        $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!',
        ])->assertRedirect(route('login'));
        $this->assertDatabaseMissing('sessions', ['id' => 'target']);
        $this->assertDatabaseHas('sessions', ['id' => 'other']);
    }

    public function test_malformed_reset_form_email_is_rejected_without_a_server_error(): void
    {
        $this->get('/reset-password/example?email[]=invalid')->assertRedirect()->assertSessionHasErrors('email');
    }
}
````

## tests/Feature/PricingFeaturesTest.php

````php
<?php

namespace Tests\Feature;

use App\Services\OrderService;
use App\Services\PricingService;
use App\Support\Money;
use Tests\CafeTestCase;

class PricingFeaturesTest extends CafeTestCase
{
    public function test_item_quantity_addon_quantity_vat_and_coupon_math(): void
    {
        $item = $this->product(['price' => '250.00', 'vat_rate' => '5.00']);
        $addon = $this->extra(['extra_price' => '60.00']);
        $item->addOns()->attach($addon);
        $this->coupon();
        $data = $this->payload($item, ['coupon_code' => 'save10', 'items' => [['menu_item_id' => $item->id, 'quantity' => 2, 'addons' => [['add_on_id' => $addon->id, 'quantity' => 2]]]]]);
        $q = app(PricingService::class)->quote($data);
        $this->assertSame('740.00', $q['subtotal']);
        $this->assertSame('74.00', $q['discount_amount']);
        $this->assertSame('33.30', $q['vat_amount']);
        $this->assertSame('699.30', $q['total']);
    }

    public function test_mixed_vat_rates_and_discount_allocate_exactly(): void
    {
        $a = $this->product(['price' => '100.00', 'vat_rate' => '5.00']);
        $b = $this->product(['price' => '200.00', 'vat_rate' => '10.00']);
        $this->coupon();
        $q = app(PricingService::class)->quote($this->payload($a, ['coupon_code' => 'SAVE10', 'items' => [['menu_item_id' => $a->id, 'quantity' => 1], ['menu_item_id' => $b->id, 'quantity' => 1]]]));
        $this->assertSame('22.50', $q['vat_amount']);
        $this->assertSame('292.50', $q['total']);
        $this->assertSame(3000, array_sum(array_map(fn ($l) => Money::minor($l['discount_amount']), $q['lines'])));
    }

    public function test_fractional_cent_discount_rounding_is_deterministic(): void
    {
        $a = $this->product(['price' => '0.05', 'vat_rate' => '0']);
        $b = $this->product(['price' => '0.05', 'vat_rate' => '0']);
        $this->coupon();
        $q = app(PricingService::class)->quote($this->payload($a, ['coupon_code' => 'SAVE10', 'items' => [['menu_item_id' => $a->id, 'quantity' => 1], ['menu_item_id' => $b->id, 'quantity' => 1]]]));
        $this->assertSame('0.01', $q['discount_amount']);
        $this->assertSame('0.09', $q['total']);
        $this->assertSame('0.01', $q['lines'][0]['discount_amount']);
    }

    public function test_zero_vat_is_supported(): void
    {
        $q = app(PricingService::class)->quote($this->payload($this->product(['vat_rate' => '0'])));
        $this->assertSame('0.00', $q['vat_amount']);
        $this->assertSame('100.00', $q['total']);
    }

    public function test_client_total_is_not_accepted(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff())->postJson('/counter/orders', $this->payload($item, ['total' => '0.01']))->assertUnprocessable()->assertJsonValidationErrors('total');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_unknown_or_disallowed_addon_cannot_be_purchased(): void
    {
        $item = $this->product();
        $addon = $this->extra();
        $this->actingAs($this->staff())->postJson('/orders/quote', $this->payload($item, ['items' => [['menu_item_id' => $item->id, 'quantity' => 1, 'addons' => [['add_on_id' => $addon->id, 'quantity' => 1]]]]]))->assertUnprocessable();
    }

    public function test_disabled_and_duplicate_addons_are_rejected(): void
    {
        $item = $this->product();
        $addon = $this->extra(['is_available' => false]);
        $item->addOns()->attach($addon);
        $this->actingAs($this->staff());
        $line = ['menu_item_id' => $item->id, 'quantity' => 1, 'addons' => [['add_on_id' => $addon->id, 'quantity' => 1]]];
        $this->postJson('/orders/quote', $this->payload($item, ['items' => [$line]]))->assertUnprocessable();
        $addon->update(['is_available' => true]);
        $line['addons'][] = $line['addons'][0];
        $this->postJson('/orders/quote', $this->payload($item, ['items' => [$line]]))->assertUnprocessable();
    }

    public function test_unavailable_product_or_combo_cannot_be_ordered(): void
    {
        $a = $this->product();
        $b = $this->product();
        $combo = $this->combo($a, $b);
        $b->setAvailability(false);
        $this->actingAs($this->staff());
        foreach ([$b, $combo] as $item) {
            $this->postJson('/counter/orders', $this->payload($item))->assertUnprocessable();
        }$this->assertDatabaseCount('orders', 0);
    }

    public function test_quote_does_not_consume_coupon_or_create_order(): void
    {
        $p = $this->coupon();
        $this->actingAs($this->staff())->postJson('/orders/quote', $this->payload($this->product(), ['coupon_code' => $p->code]))->assertOk();
        $this->assertSame(0, $p->fresh()->times_used);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_snapshots_survive_catalog_and_promotion_changes(): void
    {
        $item = $this->product();
        $addon = $this->extra();
        $item->addOns()->attach($addon);
        $coupon = $this->coupon();
        $order = app(OrderService::class)->create($this->payload($item, ['coupon_code' => $coupon->code, 'items' => [['menu_item_id' => $item->id, 'quantity' => 1, 'addons' => [['add_on_id' => $addon->id, 'quantity' => 1]]]]]), $this->staff());
        $item->updatePrice('800.00', '20.00');
        $addon->updatePrice('99.00');
        $coupon->update(['discount_percent' => '50.00']);
        $order = $order->fresh('items.addOns');
        $this->assertSame('113.40', $order->total);
        $this->assertSame('100.00', $order->items[0]->unit_price);
        $this->assertSame('20.00', $order->items[0]->addOns[0]->unit_price);
        $this->assertSame($order->total, $order->calculateTotal());
    }

    public function test_negative_or_zero_quantities_are_rejected(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff());
        foreach ([0, -1, 51] as $qty) {
            $this->postJson('/counter/orders', $this->payload($item, ['items' => [['menu_item_id' => $item->id, 'quantity' => $qty]]]))->assertUnprocessable();
        }
    }

    public function test_hundred_percent_discount_cannot_create_negative_tax_or_total(): void
    {
        $p = $this->coupon(['discount_percent' => '100.00']);
        $q = app(PricingService::class)->quote($this->payload($this->product(), ['coupon_code' => $p->code]));
        $this->assertSame('0.00', $q['total']);
        $this->assertSame('0.00', $q['vat_amount']);
    }
}
````

## tests/Feature/ProfileTest.php

````php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_can_be_updated_without_changing_email_or_verification(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertOk()->assertSee($user->email);
        $this->patch('/profile', ['name' => 'Updated Name', 'email' => $user->email, 'phone' => '+880 1712-345678'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_email_change_requires_current_password_and_new_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => 'new@example.test'])
            ->assertSessionHasErrors('current_password', null, 'profile');
        $this->assertNotSame('new@example.test', $user->fresh()->email);
        $this->patch('/profile', ['name' => $user->name, 'email' => 'NEW@EXAMPLE.TEST', 'current_password' => 'Coffee123!'])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame('new@example.test', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_duplicate_email_and_role_injection_are_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $other->email, 'role' => 'admin'])
            ->assertSessionHasErrors(['email', 'role'], null, 'profile');
        $this->assertSame('customer', $user->fresh()->role);
    }

    public function test_changing_password_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $this->actingAs($user)->put('/password', [
            'current_password' => 'Wrong123!', 'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!',
        ])->assertSessionHasErrors('current_password', null, 'password');
        $this->assertTrue(Hash::check('Coffee123!', $user->fresh()->password));
    }

    public function test_password_change_rotates_remember_token_and_logs_out(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $oldToken = $user->remember_token;
        $this->actingAs($user)->put('/password', [
            'current_password' => 'Coffee123!', 'password' => 'NewCoffee123!', 'password_confirmation' => 'NewCoffee123!',
        ])->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $this->assertGuest();
        $this->assertTrue(Hash::check('NewCoffee123!', $user->fresh()->password));
        $this->assertNotSame($oldToken, $user->fresh()->remember_token);
        $this->post('/login', ['email' => $user->email, 'password' => 'Coffee123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_password_hash_change_invalidates_an_old_session(): void
    {
        $user = User::factory()->create(['password' => 'Coffee123!']);
        $oldHash = $user->password;
        $user->password = 'NewCoffee123!';
        $user->save();
        $this->actingAs($user)->withSession(['password_hash_web' => $oldHash])->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_content_is_html_escaped(): void
    {
        $user = User::factory()->create(['name' => '<script>alert(1)</script>']);
        $this->actingAs($user)->get('/customer/dashboard')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }
}
````

## tests/Feature/PromotionPickupTest.php

````php
<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderService;
use App\Services\PricingService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\CafeTestCase;

class PromotionPickupTest extends CafeTestCase
{
    public function test_best_eligible_happy_hour_is_automatic_and_does_not_stack(): void
    {
        $this->happy(['discount_percent' => '10.00']);
        $this->happy(['discount_percent' => '20.00']);
        $this->happy(['discount_percent' => '50.00', 'minimum_spend' => '999.00']);
        $q = app(PricingService::class)->quote($this->payload($this->product()));
        $this->assertSame('20.00', $q['discount_amount']);
        $this->assertSame('84.00', $q['total']);
    }

    public function test_entered_coupon_takes_priority_without_stacking(): void
    {
        $this->happy(['discount_percent' => '20']);
        $p = $this->coupon();
        $q = app(PricingService::class)->quote($this->payload($this->product(), ['coupon_code' => $p->code]));
        $this->assertSame('10.00', $q['discount_amount']);
    }

    public function test_happy_hour_start_is_inclusive_and_end_is_exclusive(): void
    {
        $p = $this->happy(['starts_at' => now(), 'ends_at' => now()->addHour()]);
        $this->assertTrue($p->isActive());
        $this->travel(60)->minutes();
        $this->assertFalse($p->isActive());
        $q = app(PricingService::class)->quote($this->payload($this->product()));
        $this->assertNull($q['promotion']);
    }

    public function test_invalid_expired_disabled_exhausted_and_below_minimum_coupons_fail(): void
    {
        $item = $this->product();
        $p = $this->coupon();
        $this->actingAs($this->staff());
        foreach ([['code' => 'UNKNOWN'], ['ends_at' => now()->subMinute()], ['is_enabled' => false], ['times_used' => 10], ['minimum_spend' => '200']] as $change) {
            $p->forceFill(array_merge(['code' => 'SAVE10', 'ends_at' => now()->addHour(), 'is_enabled' => true, 'times_used' => 0, 'minimum_spend' => '0'], array_diff_key($change, ['code' => true])))->save();
            $this->postJson('/orders/quote', $this->payload($item, ['coupon_code' => $change['code'] ?? 'SAVE10']))->assertUnprocessable()->assertJsonValidationErrors('coupon_code');
        }
    }

    public function test_coupon_limit_is_rechecked_when_order_is_submitted(): void
    {
        $p = $this->coupon(['usage_limit' => 1]);
        $item = $this->product();
        $data = $this->payload($item, ['coupon_code' => $p->code]);
        app(PricingService::class)->quote($data);
        app(OrderService::class)->create($this->payload($item, ['coupon_code' => $p->code]), $this->staff());
        $this->actingAs($this->staff())->postJson('/counter/orders', $data)->assertUnprocessable();
        $this->assertSame(1, $p->fresh()->times_used);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_customer_can_schedule_and_view_only_own_order(): void
    {
        $user = $this->staff('customer');
        $item = $this->product();
        $data = $this->payload($item, ['order_type' => 'pickup', 'pickup_at' => now()->addHour()->format('Y-m-d\TH:i')]);
        $this->actingAs($user)->post('/preorders', $data)->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertSame($user->id, $order->customer_id);
        $this->get('/my/orders/'.$order->id)->assertOk();
        $this->get('/my/orders')->assertSee($order->number);
        $this->get('/preorders/create')->assertOk();
        $this->actingAs($this->staff('customer'))->get('/my/orders/'.$order->id)->assertNotFound();
    }

    public function test_pickup_time_limits_and_impersonation_are_enforced(): void
    {
        $item = $this->product();
        $this->actingAs($this->staff('customer'));
        foreach ([now()->subHour(), now()->addMinutes(5), now()->addDays(8)] as $time) {
            $this->postJson('/preorders', $this->payload($item, ['order_type' => 'pickup', 'pickup_at' => $time->format('Y-m-d\TH:i')]))->assertUnprocessable();
        }
        $this->postJson('/preorders', $this->payload($item, ['order_type' => 'pickup', 'pickup_at' => now()->addHour()->format('Y-m-d\TH:i'), 'customer_id' => 999]))->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_owner_can_cancel_only_pending_unpaid_pickup(): void
    {
        $user = $this->staff('customer');
        $item = $this->product();
        $o = app(OrderService::class)->create($this->payload($item, ['order_type' => 'pickup', 'pickup_at' => now()->addHour()->format('Y-m-d\TH:i')]), $user);
        $this->actingAs($this->staff('customer'))->patch('/my/orders/'.$o->id.'/cancel')->assertForbidden();
        $this->actingAs($user)->patch('/my/orders/'.$o->id.'/cancel')->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $o->fresh()->status);
    }

    public function test_customer_cancellation_rechecks_locked_state_after_staff_starts_preparation(): void
    {
        $customer = $this->staff('customer');
        $order = app(OrderService::class)->create($this->payload($this->product(), ['order_type' => 'pickup', 'pickup_at' => now()->addHour()->format('Y-m-d\TH:i')]), $customer);
        $stale = Order::findOrFail($order->id);
        $order->updateStatus('preparing');
        try {
            $stale->updateStatus('cancelled', $customer);
            $this->fail('A stale pending model must not bypass the cancellation rule.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame('preparing', $order->fresh()->status);
    }

    public function test_admin_creates_promotion_with_normalized_code(): void
    {
        $this->actingAs($this->staff('admin'))->post('/admin/promotions', ['kind' => 'coupon', 'name' => 'Welcome', 'discount_percent' => '12.50', 'minimum_spend' => '300.00', 'code' => 'welcome12', 'usage_limit' => 50, 'starts_at' => now()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDay()->format('Y-m-d\TH:i'), 'is_enabled' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promotions', ['code' => 'WELCOME12', 'kind' => 'coupon']);
    }

    public function test_invalid_promotion_dates_percent_and_limit_are_rejected(): void
    {
        $this->actingAs($this->staff('admin'))->post('/admin/promotions', ['kind' => 'happy_hour', 'name' => 'Bad', 'discount_percent' => '101', 'minimum_spend' => 0, 'starts_at' => now()->format('Y-m-d\TH:i'), 'ends_at' => now()->subHour()->format('Y-m-d\TH:i'), 'is_enabled' => 1])->assertSessionHasErrors(['discount_percent', 'ends_at']);
    }
}
````

## tests/Feature/RoleAccessTest.php

````php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public static function accessMatrix(): array
    {
        return [
            ['admin', '/admin/dashboard', 200], ['admin', '/staff/dashboard', 200], ['admin', '/customer/dashboard', 403],
            ['staff', '/admin/dashboard', 403], ['staff', '/staff/dashboard', 200], ['staff', '/customer/dashboard', 403],
            ['customer', '/admin/dashboard', 403], ['customer', '/staff/dashboard', 403], ['customer', '/customer/dashboard', 200],
        ];
    }

    #[DataProvider('accessMatrix')]
    public function test_role_permissions(string $role, string $path, int $status): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)->get($path)->assertStatus($status);
    }

    public static function roles(): array
    {
        return [['admin'], ['staff'], ['customer']];
    }

    #[DataProvider('roles')]
    public function test_dashboard_redirects_to_own_role(string $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]))->get('/dashboard')->assertRedirect(route($role.'.dashboard'));
    }

    public function test_guests_cannot_open_protected_pages(): void
    {
        foreach (['/dashboard', '/admin/dashboard', '/staff/dashboard', '/customer/dashboard', '/profile'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_users_are_redirected_away_from_login_and_register(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/login')->assertRedirect(route('dashboard'));
        $this->get('/register')->assertRedirect(route('dashboard'));
    }
}
````

## tests/TestCase.php

````php
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    //
}
````

## tests/bootstrap.php

````php
<?php

// PHPUnit applies its XML environment before loading this file. Keep Laravel's
// server-variable adapter consistent with those values, even when the terminal
// already exports database settings for the real cafe application.
require dirname(__DIR__).'/vendor/autoload.php';

foreach (['APP_ENV', 'APP_KEY', 'APP_MAINTENANCE_DRIVER', 'BCRYPT_ROUNDS',
    'BROADCAST_CONNECTION', 'CACHE_STORE', 'DB_CONNECTION', 'DB_DATABASE',
    'DB_URL', 'DB_HOST', 'DB_PORT', 'DB_USERNAME', 'DB_PASSWORD', 'MAIL_MAILER',
    'QUEUE_CONNECTION', 'SESSION_DRIVER', 'PULSE_ENABLED', 'TELESCOPE_ENABLED',
    'NIGHTWATCH_ENABLED'] as $name) {
    if (array_key_exists($name, $_ENV)) {
        $_SERVER[$name] = $_ENV[$name];
    }
}
````
