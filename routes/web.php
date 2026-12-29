<?php

use App\API\Controllers\Auth\AuthTokenController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\ParserABController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\AppController;
use App\Http\Controllers\Auth\RoleSelectionController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CityDistrictController;
use App\Http\Controllers\CookieController;
use App\Http\Controllers\CookiePolicyController;
use App\Http\Controllers\DataObjController;
use App\Http\Controllers\DetailsObjController;
use App\Http\Controllers\ErrorController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\GroupAddressObjController;
use App\Http\Controllers\ImgObjController;
use App\Http\Controllers\ImgSubjController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\MapPointController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MetroController;
use App\Http\Controllers\ObjController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SubjController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\UserVkController;
use App\Http\Controllers\ZagsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ObjFeaturesController;
use App\Http\Controllers\Admin\AdminObjController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ActionController;
use App\Http\Controllers\ClickPhoneController;
use App\Http\Controllers\Catalog\PerformerController;
use App\Http\Controllers\Catalog\PerformerRequestController;
use App\Http\Controllers\Admin\PerformerAdminController;
use App\Http\Controllers\Catalog\PerformerPhotoController;
use App\Http\Controllers\UserContactController;
use App\Http\Controllers\Catalog\PerformerPackageController;
use App\Http\Controllers\Catalog\PerformerAvatarController;

Route::middleware(['auth'])->name('catalog.request.')->group(function () {
    Route::get('/catalog/create', [PerformerRequestController::class, 'create'])->name('create');
    Route::post('/', [PerformerRequestController::class, 'store'])->name('store');
    Route::get('/my_category', [PerformerRequestController::class, 'myCategory'])->name('my_category');
    Route::get('/{performer}/edit', [PerformerRequestController::class, 'edit'])->name('edit');
    Route::put('/{performer}', [PerformerRequestController::class, 'update'])->name('update');
});

Route::get('/sitemap.xml', [SitemapController::class, 'index']);
//Auth::routes(['verify' => true]);

Route::get('/', [FrontController::class, 'show'])->name("front");

Route::get('/group_address/{id}', [GroupAddressObjController::class, 'show'])->name('group.address.show');

Route::get('/get-cities', [CityController::class, 'getCities'])->name('get-cities');
Route::post('/set-city', [CityController::class, 'setCity'])->name('set-city');
Route::get('/api/districts-by-city', [CityController::class, 'getDistrictsByCity'])->name('api.districts.by.city');
Route::get('/city-district', [CityDistrictController::class, 'create'])->name('city-district.create')->middleware('admin');
Route::post('/city-district', [CityDistrictController::class, 'store'])->name('city-district.store')->middleware('admin');

Route::get('/map_edit/subj{id}', [MapPointController::class, 'edit'])->name('map.edit')->middleware('auth');
Route::post('/map/points', [MapPointController::class, 'addSubjectToMap'])->name('map_subj.points.store');
Route::get('/map_create/subj{id}', [MapPointController::class, 'create'])->name('map.create')->middleware('auth');
Route::get('/show_map/id{id}', [MapPointController::class, 'show'])->name('show.map');
Route::delete('/destroy_map_address/id{id}', [MapPointController::class, 'destroy'])->name('destroy.map.address')->middleware('auth');

Route::get('/maps', [MapPointController::class, 'index'])->name('map.index');

Route::get('/app/android', [AppController::class, 'android'])->name('app.android');
Route::get('/app/download', [AppController::class, 'download'])->name('app.download');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('admin')->group(function () {

    Route::get('/queue-run', function () {
        Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 50]);
        return redirect()->back()->with(['message' => 'Очереди запущены']);
    })->name('queue.run');


    Route::post('/{performer}/approve', [PerformerAdminController::class, 'approve'])->name('approve');
    Route::post('/{performer}/reject', [PerformerAdminController::class, 'reject'])->name('reject');

    Route::post('/subjects/{id}/phone-click', [ClickPhoneController::class, 'store'])
        ->name('click_phone.store');

    Route::get('/sitemap/regenerate', [SitemapController::class, 'regenerate'])->name('sitemap.regenerate');

    Route::get('/admin/show_obj', [AdminObjController::class, 'findById'])->name('admin.find_id');
    Route::get('/admin/obj{id}', [AdminObjController::class, 'show'])->name('admin.show_obj');
    Route::get('/admin/obj', [AdminObjController::class, 'show'])->name('admin.show_obj');

    Route::get('/parser_ab', [ParserABController::class, 'form'])->name('parser.form');
    Route::post('/parser', [ParserABController::class, 'parse'])->name('parser.parse');
    Route::post('/parser/save', [ParserABController::class, 'store'])->name('parser.save');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::get('/reports_clear', [ReportController::class, 'clearDb'])->name('reports.clear');

    Route::get('/show/admin_panel', [AdminController::class, 'showAdminPanel'])->name('show.admin_panel');

    Route::get('/test/dadata', [TestController::class, 'dadataTest']);
    Route::get('/test/dadata/suggest', [TestController::class, 'dadataSuggest'])->name("test.dadata.suggest");


    Route::get('/test_mail', [TestController::class, 'testMail'])->name('send.mail');
    Route::post('/test_upload', [TestController::class, 'uploadImg'])->name("upload.image");
    Route::get('/test_upload', [TestController::class, 'test'])->name("test.image");
    Route::get('/clear_img', [TestController::class, 'clearImg'])->name('clear.img');

    Route::get('/mail', [MailController::class, 'show'])->name('admin_mail.show');
    Route::post('/mail', [MailController::class, 'store'])->name('admin_mail.store');

    Route::get('/admin/users/create', [AdminUserController::class, 'create'])->name('admin.users.create');
    Route::post('/admin/users/store', [AdminUserController::class, 'store'])->name('admin.users.store');

});

Route::middleware('auth')->group(function () {

    Route::post('/catalog/ava/store',[PerformerAvatarController::class, 'store'])->name('catalog.ava.store');
    Route::get('/catalog/ava/create{id}',[PerformerAvatarController::class, 'create'])->name('catalog.ava.create');

    Route::get('/catalog/{category:slug}/performer/{performer}/packages',[PerformerPackageController::class, 'edit'])->name('catalog.packages.edit');
    Route::post('/catalog/{category:slug}/performer/{performer}/packages',[PerformerPackageController::class, 'update'])->name('catalog.packages.update');

    Route::get('profile/contacts', [UserContactController::class, 'index'])->name('contacts.index');
    Route::post('profile/contacts', [UserContactController::class, 'sync'])->name('contacts.sync');

    Route::post('/catalog/take_off/{id}', [PerformerRequestController::class, 'takeOff'])->name('catalog.request.take_off'); // <-- Полное имя, как в Blade
    Route::post('/catalog/published/{id}', [PerformerRequestController::class, 'published'])->name('catalog.request.published');

    Route::get('/catalog/delete-confirm/{id}', [PerformerController::class, 'deleteCategoryConfirm'])->name('performer.category.delete_confirm');
    Route::delete('/catalog/category_destroy/{id}', [PerformerController::class, 'deleteCategory'])->name('category.destroy');
    Route::get('catalog/request/photos/create/{id}', [PerformerPhotoController::class, 'create'])->name('catalog.request.photo.create');
    Route::post('catalog/request/{performer}/photos', [PerformerPhotoController::class, 'store'])->name('catalog.request.photo.store');
    Route::delete('catalog/request/{performer}/photos/{photo}', [PerformerPhotoController::class, 'destroy'])->name('catalog.request.photo.destroy');
    Route::post('catalog/request/{performer}/photos/order', [PerformerPhotoController::class, 'changeOrder'])->name('catalog.request.photo.order');

    Route::get('/action/create', [ActionController::class, 'create'])->name('action.create');
    Route::post('/action', [ActionController::class, 'store'])->name('action.store');
    Route::get('/action/edit', [ActionController::class, 'edit'])->name('action.edit');
    Route::put('/action', [ActionController::class, 'update'])->name('action.update');
    Route::delete('/action', [ActionController::class, 'destroy'])->name('action.destroy');

    Route::get('/obj_features/create/{id}', [ObjFeaturesController::class, 'createObjFeatures'])->name('create.obj_features');
    Route::post('/obj_features/store', [ObjFeaturesController::class, 'storeObjFeatures'])->name('store.obj_features');
    Route::get('/obj_features/edit/{id}', [ObjFeaturesController::class, 'editObjFeatures'])->name('edit.obj_features');
    Route::put('/obj_features/update/{id}', [ObjFeaturesController::class, 'updateObjFeatures'])->name('update.obj_features');

    Route::get('/create_data_obj', [DataObjController::class, 'create'])->name('create.data_obj');
    Route::post('/store_data_obj', [DataObjController::class, 'store'])->name('store.data_obj');
    Route::get('/{restaurant}/edit', [DataObjController::class, 'edit'])->name('edit.data_obj');
    Route::patch('/update_data_obj{restaurant}', [DataObjController::class, 'update'])->name('update.data_obj');
    Route::delete('/destroy_data_obj{restaurant}', [DataObjController::class, 'destroy'])->name('destroy.data_obj');

    // Залы
    Route::get('/{restaurant}/halls', [DataObjController::class, 'halls'])->name('halls');
    Route::post('/{restaurant}/halls', [DataObjController::class, 'hallsStore'])->name('halls.store');


    Route::post('/add-fcm-token', [AuthTokenController::class, 'saveFcmToken']);

    Route::get('/address/suggest', [AddressController::class, 'suggest'])->name('address.suggest');
    Route::post('/address/store', [AddressController::class, 'store'])->name('address.store');

    Route::post('/update_message', [MessageController::class, 'update'])->name('update.msg');
    Route::get('/messages/load-older', [MessageController::class, 'loadOlderMessages']);
    Route::post('/add_message', [MessageController::class, 'store'])->name('add.message');
    Route::get('/chat/to_user_id/{to_user_id}', [MessageController::class, 'show'])->name('show.messages');
    Route::get('/delete_message', [MessageController::class, 'deleteMsg'])->name('delete.message');
    Route::post('/chat/delete', [MessageController::class, 'deleteChat'])->name('delete.chat');
    Route::post('/check_message', [MessageController::class, 'checkNewMsg'])->name('check.message');
    Route::post('/notified', [MessageController::class, 'notified'])->name('notified.message');
    Route::get('/my_msgs', [MessageController::class, 'myMessages'])->name('messages');

    Route::get('/profile/show', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/account/edit', [AccountController::class, 'edit'])->name('account.edit');
    Route::post('/account', [AccountController::class, 'update'])->name('account.update');
    Route::post('/account/password', [AccountController::class, 'changePassword'])->name('account.password');

    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/delete_profile', [ProfileController::class, 'deleteProfile'])->name('profile.delete_profile');

    Route::get('/role/select', [RoleSelectionController::class, 'show'])->name('role.select');
    Route::post('/role/select', [RoleSelectionController::class, 'store'])->name('role.store');
    Route::get('/role/redirect', [RoleSelectionController::class, 'redirect'])->name('role.redirect');

    Route::get('/my_obj', [ObjController::class, 'myObj'])->name("my.obj")->middleware('ensureRole:admin,restaurateur');
    Route::get('/create_obj', [ObjController::class, 'create'])->name("create.obj")->middleware('ensureRole:admin,restaurateur');
    Route::get('/edit_obj/id{id}', [ObjController::class, 'edit'])->name("obj.edit")->middleware('ensureRole:admin,restaurateur');
    Route::post('/store_obj', [ObjController::class, 'store'])->name("store.obj")->middleware('ensureRole:admin,restaurateur');
    Route::post('/update_obj', [ObjController::class, 'update'])->name("update.obj")->middleware('ensureRole:admin,restaurateur');
    Route::get('/my-objects', [ObjController::class, 'myObjects'])->name('my.objects')->middleware('ensureRole:admin,restaurateur');
    Route::get('/my-obj/{id}', [ObjController::class, 'viewObj'])->name('obj.view')->middleware('ensureRole:admin,restaurateur');
    Route::get('/my-objects/{id}/delete', [ObjController::class, 'deleteConfirm'])->name('obj.delete_confirm');
    Route::delete('/my-objects/{id}/delete', [ObjController::class, 'destroy'])->name('obj.destroy');

    Route::post('/update_details_obj', [DetailsObjController::class, 'update'])->name("update.details_obj")->middleware('ensureRole:admin,restaurateur');
    Route::post('/store_details_obj', [DetailsObjController::class, 'store'])->name("store.details_obj")->middleware('ensureRole:admin,restaurateur');
    Route::get('/create_details_obj/{id}', [DetailsObjController::class, 'create'])->name("create.details_obj")->middleware('ensureRole:admin,restaurateur');
    Route::get('/edit_details_obj/id{id}', [DetailsObjController::class, 'edit'])->name("edit.details_obj")->middleware('ensureRole:admin,restaurateur');

    Route::get('/create_subj', [SubjController::class, 'create'])->name("create.subj")->middleware('ensureRole:admin,restaurateur');
    Route::get('/edit_subj/id{id}', [SubjController::class, 'edit'])->name("edit.subj")
        ->middleware('ensureRole:admin,restaurateur');
    Route::post('/store_subj', [SubjController::class, 'store'])->name("store.subj")->middleware('ensureRole:admin,restaurateur');
    Route::post('/update_subj', [SubjController::class, 'update'])
        ->name('update.subj')->middleware('ensureRole:admin,restaurateur');
    Route::get('/subj_take_off', [SubjController::class, 'takeOff'])->name("subj.take_off")->middleware('ensureRole:admin,restaurateur');
    Route::get('/subj_publish', [SubjController::class, 'published'])->name("subj.publish")->middleware('ensureRole:admin,restaurateur');

    Route::post('/profile/change-password', [ProfileController::class, 'changePassword'])
        ->name('profile.change-password');
});

Route::prefix('catalog')->name('catalog.')->group(function () {
    Route::get('/{category:slug}', [PerformerController::class, 'index'])->name('index');
    Route::get('/{category:slug}/{performer}', [PerformerController::class, 'show'])->name('show');

});


Route::get('/regions', [CityController::class, 'index'])->name('get-regions');
Route::get('/cities/by-region/{region}', [CityController::class, 'cities'])->name('cities-by-region');
Route::post('/region/set', [CityController::class, 'setRegion'])->name('set-region');


Route::get('/privacy/cookies', [CookiePolicyController::class, 'show'])->name('cookie.policy');
Route::post('/cookie/accept', [CookieController::class, 'accept'])->name('cookie.accept');

require __DIR__ . '/auth.php';

Route::get('/show_subj/id{id}', [SubjController::class, 'show'])->name("show.subj");

Route::get('/api/metros/by-city', [MetroController::class, 'byCity'])->name('api.metros.by.city');
Route::get('/api/zags/by-city', [ZagsController::class, 'byCity'])->name('api.zags.by.city');

Route::get('/show_obj/id{id}', [ObjController::class, 'show'])->name("show.obj");

Route::post('/search', [SearchController::class, 'search'])->name("search.objs");
Route::get('/search', [SearchController::class, 'searchGet'])->name("search_get.objs");
Route::get('/show_filters', [SearchController::class, 'showFilters'])->name("show.filters");
Route::post('/api/clear-filters', [SearchController::class, 'clearFilters'])->name('clear.filters');

Route::get('/edit_img_obj/id{id}', [ImgObjController::class, 'edit'])->name("edit.img_obj")->middleware('auth');
Route::post('/img_obj_store', [ImgObjController::class, 'store'])->name('img_obj.store');
Route::post('/img_obj_update', [ImgObjController::class, 'update'])->name('img_obj.update');
Route::delete('/delete_obj_img/id{id}', [ImgObjController::class, 'destroy'])->name('img_obj.destroy');
//Route::post('/img_obj_order_change', [ImgObjController::class, 'imgOrderChange'])->name('img_obj.order_change');

Route::get('/edit_img_subj/id{id}', [ImgSubjController::class, 'edit'])->name("edit.img_subj")->middleware('auth');
Route::post('/img_subj_store', [ImgSubjController::class, 'imgSubjStore'])->name('img_subj.store')->middleware('auth');
Route::delete('/delete_subj_img/{id}/subj{subj}', [ImgSubjController::class, 'destroy'])->name('img_subj.destroy')->middleware('auth');
Route::post('/img_subj_order_change/subjId{subjId}', [ImgSubjController::class, 'imgOrderChange'])->name('img_subj.order_change')->middleware('auth');

Route::get('/image_del', [TestController::class, 'delete'])->middleware('admin');
Route::get('/test_cities', [TestController::class, 'testCities'])->name("test.cities")->middleware('admin');
Route::get('/test_img', [TestController::class, 'show'])->name("test.img")->middleware('admin');
Route::post('/store_test_img', [TestController::class, 'store'])->name('test_img_obj.store')->middleware('auth');

Route::post('/favorites_store/subj{id}', [FavoriteController::class, 'store'])->name('favorites_subj.store')->middleware('auth.api');
Route::delete('/favorites_destroy/subj{id}', [FavoriteController::class, 'destroy'])->name('favorites_subj.destroy')->middleware('auth.api');
Route::get('/favorites_subjs', [FavoriteController::class, 'index'])->name('favorites.subjs')->middleware('auth');

Route::get('/auth/vk', [UserVkController::class, 'redirectToVk'])->name('vk.auth');
Route::post('/auth/vk/save', [UserVkController::class, 'saveVkUserData']);

Route::get('/search/by-name', [SearchController::class, 'searchByName'])->name('search.by_name');
Route::get('/api/search/suggestions', [SearchController::class, 'suggestions'])->name('search.suggestions');


Route::any('/vk-auth', function () {
    return view('auth.vk-auth');
})->name('vk.auth.page');

Route::get('/unauthorized', [ErrorController::class, 'unauthorized'])->name('unauthorized');

Route::post('/cookie/accept', function (Request $request) {
    $request->session()->put('cookie_accepted', true);
    return response()->json(['status' => 'ok']);
})->name('cookie.accept')->middleware('web');

Route::get('/clear', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:cache');
    Artisan::call('view:clear');
    Artisan::call('route:clear');
    return "Кэш очищен.";
});

Route::get('/link', function () {
    Artisan::call('storage:link');
    return "Ссылка создана.";
});

Route::get('/optimize', function () {
    Artisan::call('optimize:clear');
    return "optimize:clear DONE.";
});
