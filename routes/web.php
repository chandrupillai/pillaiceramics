<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PageController, SitemapController};
use App\Http\Controllers\Admin\{AdminAuthController, StaffCustomerController, ShopController, GodownController, DashboardController, TileCategoryController, TileTypeController};
use App\Http\Controllers\Admin\{UserController, ProductionCompanyController, AdminEnquiryController, QuotationController, TileSizeController, TileProductController, CompanyController};
use App\Http\Controllers\Admin\{LocationController,BathroomVisualizerController, DailyOfferController, DailySaleController,TileCataloguePdfController, ProductTypeController};
use App\Http\Controllers\Api\{DealerEnquiryController};

/*
|--------------------------------------------------------------------------
| Public Frontend Routes
|--------------------------------------------------------------------------
*/

Route::match(['get', 'post'], '/', [PageController::class, 'index'])->name('home');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/shops', [PageController::class, 'shops'])->name('shops');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
// Location-Specific SEO Sub-Pages
Route::get('/shops/{location}', [PageController::class, 'locationDetail'])->name('shops.detail');
Route::get('/showrooms', [ShopController::class, 'index'])->name('showrooms');
Route::get('/showrooms/{slug}', [ShopController::class, 'show'])->name('showrooms.show');
Route::get('/privacy-policy', [PageController::class, 'privacyPolicy'])->name('privacy.policy');
Route::get('/terms-and-conditions', [PageController::class, 'termsAndConditions'])->name('terms.conditions');
Route::get('/leadership', [PageController::class, 'leadership'])->name('leadership');
Route::get('/staff/card/{id}', [StaffCustomerController::class, 'publicDigitalCard'])->name('staff.public.card');
Route::get('/{slug}', [StaffCustomerController::class, 'digitalCard'])->name('staff.digital-card');
Route::get('/shops/{slug}', [PageController::class, 'locationDetail'])->name('frontend.location.detail');

/*
|--------------------------------------------------------------------------
| Public Admin Auth Routes (Guest Only)
|--------------------------------------------------------------------------
*/

// Global fallback login route for expired sessions (redirects to admin login)
Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

Route::prefix('admin')->name('admin.')->middleware('guest')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
});

/*
|--------------------------------------------------------------------------
| Protected Admin Panel Routes
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super_admin,admin,staff'])->group(function () {

    // Auth & Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::get('/staff/{user}/digital-card', [StaffCustomerController::class, 'showDigitalCard'])->name('staff.digital-card');

    // Quotation Routes
    Route::get('/quotations/quick-create-new', [QuotationController::class, 'quickCreate'])->name('quotations.quick-create');
    Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
    Route::get('/quotations/create', [QuotationController::class, 'create'])->name('quotations.create');
    Route::post('/quotations', [QuotationController::class, 'store'])->name('quotations.store');
    Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
    Route::patch('/quotations/{quotation}/status', [QuotationController::class, 'updateStatus'])->name('quotations.update-status');
    Route::post('/quotations/quick-store', [QuotationController::class, 'quickStore'])->name('quotations.quick-store');

    // Locations Management
    Route::get('locations/fetch', [LocationController::class, 'fetch'])->name('locations.fetch');
    Route::resource('locations', LocationController::class);

    Route::post('/users/{id}/toggle-leadership', [StaffCustomerController::class, 'toggleLeadership'])->name('admin.staff.toggle-leadership');

    // Dealer Enquiries & Offers
    Route::get('/dealer-enquiries', [DealerEnquiryController::class, 'index'])->name('dealer-enquiries.index');
    Route::patch('/dealer-enquiries/{id}/status', [DealerEnquiryController::class, 'updateStatus'])->name('dealer-enquiries.updateStatus');
    Route::patch('/dealer-enquiries/group-status', [DealerEnquiryController::class, 'updateStatusGroup'])->name('dealer-enquiries.updateStatusGroup');
    Route::post('/dealer-enquiries/group-destroy', [DealerEnquiryController::class, 'destroyGroup'])->name('dealer-enquiries.destroyGroup');
    Route::post('/dealer-enquiries/bulk-destroy', [DealerEnquiryController::class, 'destroyGroup'])->name('dealer-enquiries.bulkDestroy');
    Route::post('/dealer-enquiries/{id}/delete', [DealerEnquiryController::class, 'destroy'])->name('dealer-enquiries.destroy');

    Route::get('/daily-offers', [DailyOfferController::class, 'index'])->name('daily-offers.index');
    Route::post('/daily-offers/store', [DailyOfferController::class, 'store'])->name('daily-offers.store');
    Route::post('/daily-offers/{id}/toggle', [DailyOfferController::class, 'toggleStatus'])->name('daily-offers.toggle');
    Route::delete('/daily-offers/{id}', [DailyOfferController::class, 'destroy'])->name('daily-offers.destroy');

    // Staff & Dealer Modules
    Route::get('/staff', [UserController::class, 'indexStaff'])->name('staff.index');
    Route::post('/staff/store', [UserController::class, 'storeStaff'])->name('staff.store');
    Route::post('/staff/{id}/update', [UserController::class, 'staffUpdate'])->name('admin.staff.update');

    Route::get('/dealers', [UserController::class, 'indexDealers'])->name('dealers.index');
    Route::post('/dealers/store', [UserController::class, 'storeDealer'])->name('dealers.store');
    Route::post('/dealers/{id}/update', [UserController::class, 'dealerUpdate'])->name('dealers.update');

    // Restricted Access Routes (Super Admin & Admin Only)
    Route::middleware('role:super_admin,admin')->group(function () {
        Route::get('users/fetch', [UserController::class, 'fetch'])->name('users.fetch');
        Route::resource('users', UserController::class);
    });

    Route::get('/tile-products/import', [TileProductController::class, 'showImportForm'])
        ->name('tile-products.import.form');
    Route::post('tile-products/import', [TileProductController::class, 'importCsv'])
        ->name('tile-products.import');
    Route::get('/tile-products/import/sample', [TileProductController::class, 'downloadSampleCsv'])
        ->name('tile-products.import.sample');
    
    Route::resource('shops', ShopController::class);

    // Godown Routes
    Route::get('godowns/fetch', [GodownController::class, 'fetch'])->name('godowns.fetch');
    Route::resource('godowns', GodownController::class);

    Route::resource('tile-categories', TileCategoryController::class)->except(['create', 'show']);
    Route::resource('tile-types', TileTypeController::class)->except(['create', 'show']);
    Route::resource('tile-sizes', TileSizeController::class)->except(['create', 'show']);
Route::get('tile-products/3d-visualizer', [TileProductController::class, 'visualizer'])
        ->name('tile-products.3d-visualizer');
        Route::get('tile-products/3d-visualizer-new', [TileProductController::class, 'visualizerDemo'])
        ->name('tile-products.3d-visualizer-new');
    Route::get('/tile-products/print-all', [TileProductController::class, 'printAll'])->name('tile-products.printAll');
    Route::patch('/tile-products/{product}/update-quantity', [TileProductController::class, 'updateQuantity'])->name('tile-products.update-quantity');
    Route::patch('/tile-products/{product}/toggle-display-front', [TileProductController::class, 'toggleDisplayFront'])->name('tile-products.toggle-display-front');
    Route::resource('tile-products', TileProductController::class);

    Route::resource('production-companies', ProductionCompanyController::class)->except(['create', 'edit', 'show']);

    Route::get('/company', [CompanyController::class, 'index'])->name('company.index');
    Route::post('/company', [CompanyController::class, 'store'])->name('company.store');

    // -------------------------------------------------------------------------
    // Daily Sales Routes (Complete: Index, Fetch, Search, Show, Edit, Update, Store, Delete)
    // -------------------------------------------------------------------------
    Route::get('/daily-sales', [DailySaleController::class, 'index'])->name('sales.index');
    Route::get('/daily-sales/reports', [DailySaleController::class, 'reports'])->name('sales.reports');
    Route::get('/daily-sales/reports/fetch', [DailySaleController::class, 'fetchReports'])->name('sales.reports.fetch');
    Route::get('/daily-sales/fetch', [DailySaleController::class, 'fetch'])->name('sales.fetch');
    Route::get('/daily-sales/search-products', [DailySaleController::class, 'searchProducts'])->name('sales.search-products');

    Route::post('/daily-sales', [DailySaleController::class, 'store'])->name('sales.store');
    Route::get('/daily-sales/{id}', [DailySaleController::class, 'show'])->name('sales.show');
    Route::get('/daily-sales/{id}/edit', [DailySaleController::class, 'edit'])->name('sales.edit');
    Route::put('/daily-sales/{id}', [DailySaleController::class, 'update'])->name('sales.update');
    Route::delete('/daily-sales/{id}', [DailySaleController::class, 'destroy'])->name('sales.destroy');

    Route::get('/product-types/fetch', [ProductTypeController::class, 'fetch'])->name('product-types.fetch');
    // Product Types Routes
    Route::resource('product-types', ProductTypeController::class);

    // Daily Sales Reports Routes
    Route::get('/daily-sales/reports', [DailySaleController::class, 'reports'])->name('sales.reports');
    Route::get('/daily-sales/reports/fetch', [DailySaleController::class, 'fetchReports'])->name('sales.reports.fetch');
    Route::get('/daily-sales/reports/pdf', [DailySaleController::class, 'exportPdf'])->name('sales.reports.pdf');
    // Whole Sales Routes (Multi-Row Invoice Style)
    Route::get('/whole-sales', [DailySaleController::class, 'wholeSalesIndex'])->name('whole-sales.index');
    Route::get('/whole-sales/fetch', [DailySaleController::class, 'wholeSalesFetch'])->name('whole-sales.fetch');
    Route::get('/whole-sales/create', [DailySaleController::class, 'wholeSalesCreate'])->name('whole-sales.create');
    Route::post('/whole-sales', [DailySaleController::class, 'wholeSalesStore'])->name('whole-sales.store');
    Route::delete('/whole-sales/{billShopName}', [DailySaleController::class, 'wholeSalesDestroyGroup'])->name('whole-sales.destroy-group');
    Route::get('/whole-sales/{billShopName}/edit', [DailySaleController::class, 'wholeSalesEdit'])->name('whole-sales.edit');
    Route::put('/whole-sales/{billShopName}', [DailySaleController::class, 'wholeSalesUpdate'])->name('whole-sales.update');
    Route::get('/whole-sales/{billShopName}/show', [DailySaleController::class, 'wholeSalesShow'])->name('whole-sales.show');
Route::get('/sales/dealers-by-staff', [DailySaleController::class, 'getDealersByStaff'])
    ->name('sales.dealers-by-staff');

    
Route::get('bathroom-visualizer', [BathroomVisualizerController::class, 'index'])
        ->name('bathroom-visualizer.index');

    Route::get('bathroom-visualizer/tiles', [BathroomVisualizerController::class, 'tiles'])
        ->name('bathroom-visualizer.tiles');

    Route::get('/tile-catalogue-pdf', [TileCataloguePdfController::class, 'index'])
        ->name('tile-catalogue-pdf.index');
    Route::get('/tile-catalogue-pdf/products-by-size', [TileCataloguePdfController::class, 'getProductsBySize'])
        ->name('tile-catalogue-pdf.products-by-size');
    Route::post('/tile-catalogue-pdf/generate', [TileCataloguePdfController::class, 'generate'])
        ->name('tile-catalogue-pdf.generate');

    // Staff Portal Group
    Route::middleware(['role:staff,sales_person'])->prefix('staff')->name('staff.')->group(function () {
        Route::get('/dealers', [StaffCustomerController::class, 'index'])->name('dealers.index')->defaults('type', 'dealer');
        Route::get('/customers', [StaffCustomerController::class, 'index'])->name('customers.index')->defaults('type', 'customer');
        Route::post('/users', [StaffCustomerController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [StaffCustomerController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [StaffCustomerController::class, 'update'])->name('users.update');
        Route::get('/products/{id}', [TileProductController::class, 'show'])->name('admin.products.show');
        Route::get('/enquiries', [AdminEnquiryController::class, 'index'])->name('enquiries.index');
        Route::patch('/enquiries/{enquiry}/status', [AdminEnquiryController::class, 'updateStatus'])->name('enquiries.update-status');
    });
});