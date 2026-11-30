<?php
/** @var Router $router */

// Storefront
$router->get('', [PageController::class, 'home']);
$router->get('jewellery', [CatalogController::class, 'index']);                // all categories
$router->get('jewellery/all', [CatalogController::class, 'all']);              // all products + filters
$router->get('jewellery/{category}', [CatalogController::class, 'category']);
$router->get('jewellery/{category}/{sub}', [CatalogController::class, 'subcategory']);
$router->get('jewellery/{category}/{sub}/{design}', [CatalogController::class, 'design']);
$router->get('jewellery/{category}/{sub}/{design}/{style}', [CatalogController::class, 'design']);   // one style number

// Search engines
$router->get('robots.txt', [SeoController::class, 'robots']);
$router->get('sitemap.xml', [SeoController::class, 'sitemap']);
// the old one-page demo (demo.php) now points to the real product page
$router->get('demo.php', fn() => redirect('jewellery/earrings/diamond-gold-studs/emerald-cut-prong-set-diamond-stud-earrings-ce17735', 301));

// Header + footer for the main inventory site (its pages show the shop's header/footer)
$router->post('chrome', [ChromeController::class, 'render']);

// Display currency – form post, then back to the same page
$router->post('currency', [PageController::class, 'currency']);

// Enquiry
$router->get('enquiry', [EnquiryController::class, 'show']);
$router->post('enquiry', [EnquiryController::class, 'submit']);
$router->get('enquiry/thank-you', [EnquiryController::class, 'thankYou']);

// JSON API (live filters, enquiry selection, quick forms)
$router->post('api/products', [ApiController::class, 'products']);
$router->get('api/enquiry', [ApiController::class, 'enquiry']);
$router->post('api/enquiry/toggle', [ApiController::class, 'enquiryToggle']);
$router->post('api/enquiry/add', [ApiController::class, 'enquiryAdd']);
$router->post('api/enquiry/update', [ApiController::class, 'enquiryUpdate']);
$router->post('api/enquiry/remove', [ApiController::class, 'enquiryRemove']);
$router->post('api/question', [EnquiryController::class, 'quick']);              // "Ask a question" / "Book an appointment"

// ---------------------------------------------------------------- Admin
$router->get('admin', [AdminController::class, 'dashboard']);
$router->get('admin/login', [AdminController::class, 'login']);
$router->post('admin/login', [AdminController::class, 'login']);
$router->post('admin/logout', [AdminController::class, 'logout']);
$router->get('admin/account', [AdminController::class, 'account']);
$router->post('admin/account', [AdminController::class, 'account']);

// products (designs) and style numbers
$router->get('admin/products', [AdminProductController::class, 'index']);
$router->post('admin/products/bulk', [AdminProductController::class, 'bulk']);
$router->get('admin/products/sheet', [AdminSheetController::class, 'index']);       // spreadsheet editor (before {id})
$router->post('admin/products/sheet', [AdminSheetController::class, 'save']);
$router->get('admin/products/new', [AdminProductEditController::class, 'create']);
$router->post('admin/products/new', [AdminProductEditController::class, 'store']);
$router->get('admin/products/{id}', [AdminProductEditController::class, 'edit']);
$router->post('admin/products/{id}', [AdminProductEditController::class, 'update']);
$router->post('admin/products/{id}/delete', [AdminProductController::class, 'trashDesign']);
$router->get('admin/styles/{id}', [AdminProductController::class, 'style']);
$router->post('admin/styles/{id}', [AdminProductController::class, 'saveStyle']);
$router->post('admin/styles/{id}/toggle', [AdminProductController::class, 'toggleStyle']);
$router->post('admin/styles/{id}/delete', [AdminProductController::class, 'trashStyle']);
$router->post('admin/styles/{id}/images', [AdminProductController::class, 'uploadImages']);
$router->post('admin/styles/{id}/images/attach', [AdminMediaController::class, 'attachToStyle']);    // library picker (before {image})
$router->post('admin/styles/{id}/images/copy', [AdminProductEditController::class, 'copyImages']);    // before {image}
$router->post('admin/styles/{id}/images/{image}', [AdminProductController::class, 'imageAction']);
$router->get('admin/trash', [AdminProductController::class, 'trash']);
$router->post('admin/trash/bulk', [AdminProductController::class, 'trashBulk']);
$router->post('admin/trash/empty', [AdminProductController::class, 'emptyTrash']);

// media library
$router->get('admin/media', [AdminMediaController::class, 'index']);
$router->post('admin/media/upload', [AdminMediaController::class, 'upload']);
$router->post('admin/media/bulk', [AdminMediaController::class, 'bulk']);
$router->get('admin/media/picker', [AdminMediaController::class, 'picker']);
$router->get('admin/media/{id}', [AdminMediaController::class, 'show']);
$router->post('admin/media/{id}', [AdminMediaController::class, 'update']);
$router->post('admin/media/{id}/attach', [AdminMediaController::class, 'attach']);
$router->post('admin/media/{id}/detach', [AdminMediaController::class, 'detach']);
$router->post('admin/media/{id}/delete', [AdminMediaController::class, 'delete']);

// bulk import / export / delete
$router->get('admin/import', [AdminImportController::class, 'index']);
$router->post('admin/import', [AdminImportController::class, 'upload']);
$router->post('admin/import/apply', [AdminImportController::class, 'apply']);
$router->post('admin/import/cancel', [AdminImportController::class, 'cancel']);
$router->post('admin/import/delete', [AdminImportController::class, 'deleteList']);
$router->get('admin/export/{format}', [AdminImportController::class, 'export']);

// categories
$router->get('admin/categories', [AdminCategoryController::class, 'index']);
$router->get('admin/categories/new', [AdminCategoryController::class, 'create']);
$router->post('admin/categories/new', [AdminCategoryController::class, 'store']);
$router->post('admin/categories/collections', [AdminCategoryController::class, 'collections']);
$router->get('admin/categories/{id}', [AdminCategoryController::class, 'edit']);
$router->post('admin/categories/{id}', [AdminCategoryController::class, 'update']);
$router->post('admin/categories/{id}/move', [AdminCategoryController::class, 'move']);
$router->post('admin/categories/{id}/toggle', [AdminCategoryController::class, 'toggle']);
$router->post('admin/categories/{id}/delete', [AdminCategoryController::class, 'delete']);

// enquiries
$router->get('admin/enquiries', [AdminEnquiryController::class, 'index']);
$router->get('admin/enquiries/export', [AdminEnquiryController::class, 'export']);
$router->get('admin/enquiries/{id}', [AdminEnquiryController::class, 'show']);
$router->post('admin/enquiries/{id}', [AdminEnquiryController::class, 'update']);
$router->post('admin/enquiries/{id}/resend', [AdminEnquiryController::class, 'resend']);
$router->post('admin/enquiries/{id}/delete', [AdminEnquiryController::class, 'delete']);

// settings & users
$router->get('admin/pricing', [AdminPricingController::class, 'index']);
$router->post('admin/pricing', [AdminPricingController::class, 'save']);
$router->post('admin/pricing/gold', [AdminPricingController::class, 'refreshGold']);
$router->post('admin/pricing/qualities', [AdminPricingController::class, 'saveQualities']);
$router->post('admin/pricing/qualities/{id}/delete', [AdminPricingController::class, 'deleteQuality']);
$router->get('admin/settings', [AdminController::class, 'settings']);
$router->post('admin/settings', [AdminController::class, 'saveSettings']);
$router->post('admin/settings/rates', [AdminController::class, 'updateRates']);
$router->post('admin/settings/test-mail', [AdminController::class, 'testMail']);
$router->get('admin/users', [AdminController::class, 'users']);
$router->post('admin/users', [AdminController::class, 'createUser']);
$router->post('admin/users/{id}', [AdminController::class, 'updateUser']);
