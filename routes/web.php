<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Site;
use App\Http\Middleware\AdminContext;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website — multi-venue discovery and booking requests
|--------------------------------------------------------------------------
*/
Route::get('/', Site\HomeController::class)->name('home');
Route::get('/venues', [Site\VenueController::class, 'index'])->name('venues.index');
Route::get('/venues/{venue:slug}', [Site\VenueController::class, 'show'])->name('venues.show');
Route::post('/venues/{venue:slug}/enquiry', [Site\EnquiryController::class, 'store'])->middleware('throttle:10,1')->name('venues.enquiry');

Route::scopeBindings()->group(function () {
    Route::get('/venues/{venue:slug}/halls/{hall:slug}', [Site\HallController::class, 'show'])->name('halls.show');
    Route::get('/venues/{venue:slug}/halls/{hall:slug}/availability', [Site\HallController::class, 'availability'])->middleware('throttle:60,1')->name('halls.availability');
    Route::post('/venues/{venue:slug}/halls/{hall:slug}/request', [Site\BookingRequestController::class, 'store'])->middleware('throttle:10,1')->name('halls.request');
});

Route::get('/booking-requests/{reference}', [Site\BookingRequestController::class, 'show'])->middleware('signed')->name('booking-requests.show');

/*
| Auth
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/my/bookings', [Site\PortalController::class, 'bookings'])->middleware('auth')->name('portal.bookings');

/*
|--------------------------------------------------------------------------
| Administration — organization + venue scoped
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', AdminContext::class])->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::post('/switch-venue', [Admin\DashboardController::class, 'switchVenue'])->name('switch-venue');

    Route::get('/calendar', [Admin\CalendarController::class, 'index'])->name('calendar');
    Route::get('/calendar/events', [Admin\CalendarController::class, 'events'])->name('calendar.events');

    // Venues
    Route::get('/venues', [Admin\VenueController::class, 'index'])->name('venues.index');
    Route::get('/venues/create', [Admin\VenueController::class, 'create'])->name('venues.create');
    Route::post('/venues', [Admin\VenueController::class, 'store'])->name('venues.store');
    Route::get('/venues/{venue}', [Admin\VenueController::class, 'show'])->name('venues.show');
    Route::get('/venues/{venue}/edit', [Admin\VenueController::class, 'edit'])->name('venues.edit');
    Route::put('/venues/{venue}', [Admin\VenueController::class, 'update'])->name('venues.update');
    Route::post('/venues/{venue}/toggle', [Admin\VenueController::class, 'toggle'])->name('venues.toggle');
    Route::post('/venues/{venue}/images', [Admin\VenueController::class, 'uploadImages'])->name('venues.images.store');
    Route::delete('/venues/{venue}/images/{image}', [Admin\VenueController::class, 'destroyImage'])->name('venues.images.destroy');
    Route::put('/venues/{venue}/staff', [Admin\VenueController::class, 'updateStaff'])->name('venues.staff');
    Route::get('/venues/{venue}/calendar', [Admin\CalendarController::class, 'venue'])->name('venues.calendar');
    Route::post('/venues/{venue}/packages', [Admin\VenueSettingsController::class, 'storePackage'])->name('venues.packages.store');
    Route::post('/packages/{package}/toggle', [Admin\VenueSettingsController::class, 'destroyPackage'])->name('packages.toggle');
    Route::post('/venues/{venue}/blocked-dates', [Admin\VenueSettingsController::class, 'storeBlockedDate'])->name('venues.blocked.store');
    Route::delete('/blocked-dates/{blockedDate}', [Admin\VenueSettingsController::class, 'destroyBlockedDate'])->name('blocked.destroy');

    // Halls (always inside a venue)
    Route::get('/venues/{venue}/halls/create', [Admin\HallController::class, 'create'])->name('halls.create');
    Route::post('/venues/{venue}/halls', [Admin\HallController::class, 'store'])->name('halls.store');
    Route::get('/halls/{hall}/edit', [Admin\HallController::class, 'edit'])->name('halls.edit');
    Route::put('/halls/{hall}', [Admin\HallController::class, 'update'])->name('halls.update');

    // Bookings
    Route::get('/bookings/availability', [Admin\BookingController::class, 'availability'])->name('bookings.availability');
    Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [Admin\BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [Admin\BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/edit', [Admin\BookingController::class, 'edit'])->name('bookings.edit');
    Route::put('/bookings/{booking}', [Admin\BookingController::class, 'update'])->name('bookings.update');
    Route::post('/bookings/{booking}/transition', [Admin\BookingController::class, 'transition'])->name('bookings.transition');
    Route::post('/bookings/{booking}/payments', [Admin\BookingActivityController::class, 'storePayment'])->name('bookings.payments.store');
    Route::post('/bookings/{booking}/events', [Admin\BookingActivityController::class, 'storeEvent'])->name('bookings.events.store');
    Route::delete('/bookings/{booking}/events/{event}', [Admin\BookingActivityController::class, 'destroyEvent'])->name('bookings.events.destroy');
    Route::post('/bookings/{booking}/communications', [Admin\BookingActivityController::class, 'storeCommunication'])->name('bookings.communications.store');

    // Enquiries
    Route::get('/enquiries', [Admin\EnquiryController::class, 'index'])->name('enquiries.index');
    Route::get('/enquiries/create', [Admin\EnquiryController::class, 'create'])->name('enquiries.create');
    Route::post('/enquiries', [Admin\EnquiryController::class, 'store'])->name('enquiries.store');
    Route::get('/enquiries/{enquiry}', [Admin\EnquiryController::class, 'show'])->name('enquiries.show');
    Route::put('/enquiries/{enquiry}', [Admin\EnquiryController::class, 'update'])->name('enquiries.update');
    Route::post('/enquiries/{enquiry}/communications', [Admin\EnquiryController::class, 'storeCommunication'])->name('enquiries.communications.store');

    // Customers
    Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');

    // Organization admin
    Route::get('/team', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/team/create', [Admin\UserController::class, 'create'])->name('users.create');
    Route::post('/team', [Admin\UserController::class, 'store'])->name('users.store');
    Route::get('/team/{user}/edit', [Admin\UserController::class, 'edit'])->name('users.edit');
    Route::put('/team/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::get('/organization', [Admin\OrganizationController::class, 'edit'])->name('organization.edit');
    Route::put('/organization', [Admin\OrganizationController::class, 'update'])->name('organization.update');
    Route::post('/organization/event-types', [Admin\OrganizationController::class, 'storeEventType'])->name('event-types.store');
    Route::post('/organization/event-types/{eventType}/toggle', [Admin\OrganizationController::class, 'toggleEventType'])->name('event-types.toggle');
});
