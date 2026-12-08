<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attempt');
$routes->get('logout', 'AuthController::logout');
$routes->get('manifest.json', 'SettingsController::manifest');
$routes->get('app-icon/(:num)', 'SettingsController::appIcon/$1');

$routes->group('', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'DashboardController::index');
    $routes->get('briefing', 'DashboardController::briefing');
    $routes->get('villages', 'VillageController::index');
    $routes->get('villages/(:num)', 'VillageController::detail/$1');

    $routes->get('residents', 'SampleResidentController::index');
    // อาชีพ / การเข้าร่วมโครงการ (ปรับแก้ครั้งที่ 1)
    $routes->get('occupations', 'ParticipationController::occupations');
    $routes->get('occupations/report', 'ParticipationController::occupationReport');
    $routes->get('participation', 'ParticipationController::projects');
    $routes->get('participation/search', 'ParticipationController::search', ['filter' => 'role:super_admin,registrar_analyst,field_officer']);
    $routes->post('participation/occupations/(:num)', 'ParticipationController::saveOccupations/$1', ['filter' => 'role:super_admin,registrar_analyst,field_officer']);
    $routes->post('participation/save', 'ParticipationController::save', ['filter' => 'role:super_admin,registrar_analyst,field_officer']);
    $routes->post('participation/(:num)/delete', 'ParticipationController::delete/$1', ['filter' => 'role:super_admin,registrar_analyst,field_officer']);
    $routes->get('residents/create', 'SampleResidentController::create', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->post('residents/store', 'SampleResidentController::store', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->post('residents/approve/(:num)', 'SampleResidentController::approve/$1', ['filter' => 'role:super_admin,registrar_analyst']);
    $routes->get('residents/export-csv', 'SampleResidentController::exportCsv', ['filter' => 'role:super_admin,registrar_analyst,executive_viewer']);
    $routes->get('residents/print-report', 'SampleResidentController::printOfficialReport');

    $routes->get('residents/edit/(:segment)', 'SampleResidentController::edit/$1', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->post('residents/update/(:segment)', 'SampleResidentController::update/$1', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);

    $routes->get('assistance', 'AssistanceController::index');
    $routes->get('gallery', 'GalleryController::index');
    $routes->post('gallery/upload', 'GalleryController::upload', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->post('gallery/delete/(:num)', 'GalleryController::delete/$1', ['filter' => 'role:super_admin']);
    $routes->get('settings', 'SettingsController::index', ['filter' => 'role:super_admin']);
    $routes->post('settings', 'SettingsController::save', ['filter' => 'role:super_admin']);
    $routes->get('users', 'UserController::index', ['filter' => 'role:super_admin']);
    $routes->post('users/save', 'UserController::save', ['filter' => 'role:super_admin']);
    $routes->get('profile', 'UserController::profile');
    $routes->post('profile/password', 'UserController::changePassword');
    $routes->get('households', 'HouseholdController::index');
    $routes->get('households/(:num)', 'HouseholdController::show/$1');
    $routes->post('households/(:num)/update', 'HouseholdController::update/$1', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->post('households/(:num)/photos', 'HouseholdController::uploadPhoto/$1', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->post('households/photo-delete/(:num)', 'HouseholdController::deletePhoto/$1', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->get('population', 'PopulationController::index');
    $routes->post('population/record', 'PopulationController::record', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->get('education', 'EducationController::index');
    $routes->post('education/schools', 'EducationController::saveSchool', ['filter' => 'role:super_admin,registrar_analyst']);
    $routes->post('education/schools/(:num)', 'EducationController::saveSchool/$1', ['filter' => 'role:super_admin,registrar_analyst']);
    $routes->get('registry', 'RegistryController::index');
    $routes->post('registry/batch', 'RegistryController::batch', ['filter' => 'role:super_admin,registrar_analyst']);
    $routes->get('reports/emails', 'EmailSampleController::index', ['filter' => 'role:super_admin,registrar_analyst,executive_viewer']);
    $routes->post('reports/emails/send', 'EmailSampleController::send', ['filter' => 'role:super_admin']);
    $routes->group('settings', ['filter' => 'role:super_admin'], static function ($routes) {
        $routes->get('notify', 'IntegrationController::notify');
        $routes->post('notify', 'IntegrationController::saveNotify');
        $routes->post('notify/test', 'IntegrationController::testNotify');
        $routes->post('notify/digest', 'IntegrationController::sendDigest');
        $routes->get('ai', 'IntegrationController::ai');
        $routes->post('ai', 'IntegrationController::saveAi');
        $routes->post('ai/models', 'IntegrationController::aiModels');
        $routes->get('registry', 'IntegrationController::registry');
        $routes->post('registry', 'IntegrationController::saveRegistry');
        $routes->get('access', 'IntegrationController::access');
        $routes->post('access', 'IntegrationController::saveAccess');
        $routes->get('appearance', 'IntegrationController::appearance');
        $routes->post('appearance', 'IntegrationController::saveAppearance');
        $routes->get('history', 'IntegrationController::history');
        $routes->post('history/(:num)/restore', 'IntegrationController::restoreHistory/$1');
        $routes->get('display', 'IntegrationController::display');
        $routes->post('display', 'IntegrationController::saveDisplay');
        $routes->post('display/preview', 'IntegrationController::previewDisplay');
        $routes->get('menu', 'IntegrationController::menu');
        $routes->post('menu', 'IntegrationController::saveMenu');
        $routes->post('menu/reset', 'IntegrationController::resetMenu');
        $routes->get('alerts', 'MonitoringController::alerts');
        $routes->post('alerts', 'MonitoringController::saveAlert');
        $routes->post('alerts/delete/(:num)', 'MonitoringController::deleteAlert/$1');
        $routes->get('targets', 'MonitoringController::targets');
        $routes->post('targets', 'MonitoringController::saveTargets');
        $routes->post('targets/round', 'MonitoringController::startRound');
    });
    $routes->get('energy', 'EnergyController::index');
    $routes->post('energy/context', 'EnergyController::saveContext', ['filter' => 'role:super_admin']);
    $routes->post('energy/area/(:num)', 'EnergyController::saveArea/$1', ['filter' => 'role:super_admin,registrar_analyst']);
    $routes->post('households/(:num)/energy', 'EnergyController::saveHousehold/$1', ['filter' => 'role:super_admin,registrar_analyst,field_officer']);
    $routes->get('data-quality', 'MonitoringController::dataQuality', ['filter' => 'role:super_admin,registrar_analyst']);
    $routes->get('fieldwork', 'MonitoringController::fieldwork', ['filter' => 'role:super_admin,registrar_analyst,field_officer']);
    $routes->post('fieldwork/assign', 'MonitoringController::assign', ['filter' => 'role:super_admin,registrar_analyst']);
    $routes->post('fieldwork/(:num)/status', 'MonitoringController::taskStatus/$1', ['filter' => 'role:super_admin,registrar_analyst,field_officer']);
    $routes->group('import', ['filter' => 'role:super_admin,registrar_analyst'], static function ($routes) {
        $routes->get('/', 'MonitoringController::importForm');
        $routes->get('template', 'MonitoringController::importTemplate');
        $routes->post('upload', 'MonitoringController::importUpload');
        $routes->post('preview', 'MonitoringController::importPreview');
        $routes->post('confirm', 'MonitoringController::importConfirm');
    });
    $routes->get('reports/monthly', 'MonitoringController::monthly');
    $routes->get('reports/monthly/pdf', 'MonitoringController::monthlyPdfDownload');
    $routes->get('gis-map', 'GisMapController::index');
    $routes->group('gis-map/boundaries', ['filter' => 'role:super_admin,registrar_analyst'], static function ($routes) {
        $routes->get('/', 'GisMapController::boundaries');
        $routes->get('export', 'GisMapController::exportBoundaries');
        $routes->post('import', 'GisMapController::importBoundaries');
        $routes->post('auto', 'GisMapController::autoBoundaries');
        $routes->post('(:num)', 'GisMapController::saveBoundary/$1');
        $routes->post('(:num)/delete', 'GisMapController::deleteBoundary/$1');
    });
    $routes->get('projects-budget', 'ProjectController::budgetDashboard');
    $routes->get('field-offline', 'FieldOfflineController::index');
    $routes->get('field-offline/bootstrap', 'FieldOfflineController::bootstrap');
    $routes->get('field-offline/roster', 'FieldOfflineController::roster', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    $routes->get('about-foundation', 'ProjectController::about');
    $routes->get('audit-logs', 'AuditLogController::index', ['filter' => 'role:super_admin']);

    $routes->group('api/v1', static function ($routes) {
        $routes->get('csrf', 'Api\OfflineSyncApiController::csrf');
        $routes->get('summary', 'Api\AnalyticsApiController::summary');
        $routes->get('residents', 'Api\AnalyticsApiController::filterResidents');
        $routes->get('residents/(:segment)', 'Api\AnalyticsApiController::residentDetail/$1');
        $routes->post('residents/(:segment)/reveal-cid', 'Api\AnalyticsApiController::revealCid/$1', ['filter' => 'role:super_admin,registrar_analyst']);
        $routes->post('score-preview', 'Api\AnalyticsApiController::scorePreview');
        $routes->get('residents/(:segment)/assistance', 'AssistanceController::list/$1');
        $routes->post('residents/(:segment)/assistance', 'AssistanceController::add/$1', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
        $routes->get('ai/summary', 'Api\AiApiController::show');
        $routes->post('ai/summary', 'Api\AiApiController::generate');
        $routes->post('residents/(:segment)/registry-check', 'RegistryController::check/$1', ['filter' => 'role:super_admin,registrar_analyst']);
        $routes->get('gis-layers', 'Api\AnalyticsApiController::gisLayers');
        $routes->post('residents/(:segment)/consent', 'MonitoringController::consent/$1', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
        $routes->post('offline-sync', 'Api\OfflineSyncApiController::syncBatch', ['filter' => 'role:super_admin,field_officer,registrar_analyst']);
    });
});
