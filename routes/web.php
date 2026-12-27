<?php
/** @var \Laravel\Lumen\Routing\Router $router */

/*
|--------------------------------------------------------------------------
| Application Routes
|--------------------------------------------------------------------------
|
| Here is where you can register all of the routes for an application.
| It is a breeze. Simply tell Lumen the URIs it should respond to
| and give it the Closure to call when that URI is requested.
|
*/

$router->get('/', function () use ($router) {
    return $router->app->version();
});

$router->post('auth/login', 'AuthController@redirectToProvider');
$router->get('auth/login/callback', 'AuthController@handleProviderCallback');

$router->post('user', 'AuthController@create');
$router->get('send-email-verification' ,'MailController@mailVerification');
$router->get('send-invoice' ,'MailController@invoice');

// $router->get('research-recap-o', 'ResearchRecapController@index');

$router->group([ 'prefix' => '/', 'middleware' => ['auth'] ], function () use ($router) {
    $router->get('user', 'AuthController@show');
    $router->get('user/self', 'AuthController@self');

    $router->get('research', 'ResearchController@index');
    $router->post('research', 'ResearchController@create');
    $router->post('research/update', 'ResearchController@update');
    $router->put('research/verification', 'ResearchController@verification');
    $router->put('research/update-usage-period', 'ResearchController@updateUsagePeriod');
    $router->put('research/request-done-usage', 'ResearchController@requestDoneUsage');
    $router->put('research/done-usage', 'ResearchController@doneUsage');
    $router->put('research/revert', 'ResearchController@revertToUsageStatus');

    $router->get('research-usage', 'ResearchUsageController@index');
    $router->post('research-usage', 'ResearchUsageController@create');
    $router->put('research-usage', 'ResearchUsageController@update');
    $router->post('research-usage-admin', 'ResearchUsageController@createByAdmin');
    $router->put('research-usage/verification', 'ResearchUsageController@verification');

    $router->get('research-usage/return-tool', 'ResearchUsageController@returnTool');
    $router->put('research-usage/return-tool', 'ResearchUsageController@returnToolUpdate');

    $router->get('research-usage/history', 'ResearchUsageController@historyUsage');
    $router->get('research-usage/history-detail', 'ResearchUsageController@historyUsageDetail');

    $router->get('research-usage/usage', 'ResearchUsageController@verifiedUsage');
    $router->get('research-usage/usage-tool', 'ResearchUsageController@verifiedUsageTool');

    $router->post('research-usage/extend', 'ResearchUsageController@extend');

    $router->get('research-payment', 'ResearchPaymentController@index');
    $router->get('research-payment/bill', 'ResearchPaymentController@bill');
    $router->get('research-payment/invoice', 'ResearchPaymentController@invoice');
    $router->get('research-payment/invoice/detail', 'ResearchPaymentController@detailInvoice');
    $router->get('research-payment/invoice/print', 'ResearchPaymentController@printInvoice');
    $router->post('research-payment/invoice', 'ResearchPaymentController@createInvoice');
    $router->post('research-payment/invoice/payment', 'ResearchPaymentController@payInvoice');
    $router->put('research-payment/invoice/verification', 'ResearchPaymentController@verificationInvoice');
    $router->put('research-payment/invoice/cancel', 'ResearchPaymentController@cancelInvoice');

    $router->get('research-recap', 'ResearchRecapController@index');
    $router->get('research-recap/item', 'ResearchRecapController@item');
    $router->get('research-recap/instrument', 'ResearchRecapController@instrument');

    $router->get('return-deposit', 'ReturnDepositController@index');
    $router->post('return-deposit/return', 'ReturnDepositController@returnDeposit');

    $router->get('officer', 'OfficerController@index');
    $router->put('officer', 'OfficerController@update');
    $router->put('officer/activate', 'OfficerController@activate');
    $router->delete('officer', 'OfficerController@delete');

    $router->get('registrant', 'RegistrantController@index');
    $router->put('registrant', 'RegistrantController@update');
    $router->put('registrant/activate', 'RegistrantController@activate');
    $router->delete('registrant', 'RegistrantController@delete');

    $router->get('submission-lab-free', 'SubmissionLabFreeController@index');
    $router->post('submission-lab-free', 'SubmissionLabFreeController@create');
    $router->get('submission-lab-free/detail', 'SubmissionLabFreeController@show');
    $router->get('submission-lab-free/lab-history', 'SubmissionLabFreeController@labHistory');
    $router->get('submission-lab-free/check-can-submission', 'SubmissionLabFreeController@checkCanSubmission');
    $router->get('submission-lab-free/verification', 'SubmissionLabFreeController@verificationList');
    $router->put('submission-lab-free/verification', 'SubmissionLabFreeController@verification');
    $router->put('submission-lab-free/print', 'SubmissionLabFreeController@print');
    $router->put('submission-lab-free/verification-as-laboran', 'SubmissionLabFreeController@verificationAsLaboran');
    
    $router->get('research-type', 'ResearchTypeController@index');
    $router->get('research-purpose', 'ResearchPurposeController@index');
    $router->get('research-map', 'ResearchMapController@index');
    $router->get('usage-type', 'UsageTypeController@index');
    $router->get('object-type', 'ObjectTypeController@index');
    $router->get('payment-type', 'PaymentTypeController@index');

    $router->get('laboratory', 'LaboratoryController@index');
    $router->get('laboratory-master', 'LaboratoryController@indexMaster');
    $router->get('laboratory-auth', 'LaboratoryController@getByAuth');
    $router->post('laboratory', 'LaboratoryController@create');
    $router->put('laboratory', 'LaboratoryController@update');
    $router->put('laboratory/activate', 'LaboratoryController@activate');

    $router->post('survey', 'SurveyController@create');
    $router->get('survey/question', 'SurveyController@question');

    $router->get('unit', 'UnitController@index');
    $router->get('unit-master', 'UnitController@indexMaster');
    $router->post('unit', 'UnitController@create');
    $router->put('unit', 'UnitController@update');
    $router->put('unit/activate', 'UnitController@activate');
    $router->delete('unit', 'UnitController@delete');

    $router->get('tool', 'ToolController@index');
    $router->get('tool-master', 'ToolController@indexMaster');
    $router->post('tool', 'ToolController@create');
    $router->put('tool', 'ToolController@update');
    $router->put('tool/activate', 'ToolController@activate');
    $router->delete('tool', 'ToolController@delete');

    $router->get('item', 'ItemController@index');
    $router->get('item-master', 'ItemController@indexMaster');
    $router->post('item', 'ItemController@create');
    $router->put('item', 'ItemController@update');
    $router->put('item/activate', 'ItemController@activate');
    $router->delete('item', 'ItemController@delete');

    $router->get('instrument', 'InstrumentController@index');
    $router->get('instrument-master', 'InstrumentController@indexMaster');
    $router->post('instrument', 'InstrumentController@create');
    $router->put('instrument', 'InstrumentController@update');
    $router->put('instrument/activate', 'InstrumentController@activate');
    $router->delete('instrument', 'InstrumentController@delete');

    $router->get('instrument-recap', 'InstrumentRecapController@index');

    $router->get('pembagian-periode', 'PembagianPeriodeController@index');
    $router->get('pembagian-periode/detail', 'PembagianPeriodeController@detail');
    $router->put('pembagian-periode/transfer', 'PembagianPeriodeController@markTransferred');
    $router->post('pembagian-periode', 'PembagianPeriodeController@save');
    $router->put('pembagian-periode', 'PembagianPeriodeController@save');

    $router->get('lecturer', 'LecturerController@index');
    $router->get('lecturer-master', 'LecturerController@indexMaster');
    $router->post('lecturer', 'LecturerController@create');
    $router->put('lecturer', 'LecturerController@update');
    $router->put('lecturer/activate', 'LecturerController@activate');
    // $router->delete('lecturer', 'LecturerController@delete');

    $router->get('catalog', 'CatalogController@index');

    $router->get('role', 'RoleController@index');
    $router->get('status', 'StatusController@index');
    $router->get('submission-status', 'StatusSubmissionController@index');
    $router->get('payment-status', 'StatusPaymentController@index');
    $router->get('return-deposit-status', 'StatusReturnDepositController@index');
    $router->get('verification-user-status', 'StatusVerificationController@index');
    $router->get('lab-free-status', 'StatusSubmissionLabFreeController@index');
    $router->get('institutes', 'InstituteController@index');
    $router->get('colleges', 'CollegeController@index');
    $router->get('organization', 'OrganizationController@index');
    $router->get('file', 'FileController@show');
    $router->get('file-invoice', 'FileController@invoice');
    $router->get('file-deposit', 'FileController@deposit');
    $router->get('file-test', 'FileController@submissionTest');

    $router->get('test-parameter', 'TestParameterController@index');
    $router->post('test-parameter', 'TestParameterController@create');
    $router->put('test-parameter', 'TestParameterController@update');

    $router->get('test', 'TestController@index');
    $router->post('test', 'TestController@create');
    $router->post('test/verification', 'TestController@verification');
    $router->post('test/generate-code', 'TestController@generateSampleCode');
    $router->post('test/repayment', 'TestController@generateRepaymentInvoice');

    $router->get('test-payment', 'TestPaymentController@index');
    $router->get('test-payment/bill', 'TestPaymentController@bill');
    $router->get('test-payment/invoice', 'TestPaymentController@invoice');
    $router->get('test-payment/invoice/detail', 'TestPaymentController@detailInvoice');
    $router->get('test-payment/invoice/print', 'TestPaymentController@printInvoice');
    $router->post('test-payment/invoice/payment', 'TestPaymentController@payInvoice');
    $router->put('test-payment/invoice/verification', 'TestPaymentController@verificationInvoice');

    $router->get('test-analysis', 'TestSampleAnalysisController@index');
    $router->get('test-analysis/analyst', 'TestSampleAnalysisController@indexAnalyst');
    $router->get('test-analysis/supervisor', 'TestSampleAnalysisController@indexSupervisor');
    $router->get('test-analysis/progress-detail', 'TestSampleAnalysisController@progressDetail');
    $router->put('test-analysis/start', 'TestSampleAnalysisController@updateStart');
    $router->put('test-analysis/cancel', 'TestSampleAnalysisController@updateCancel');
    $router->put('test-analysis/request-done', 'TestSampleAnalysisController@updateRequestDone');
    $router->put('test-analysis/verification-done', 'TestSampleAnalysisController@verificationRequestDone');
    $router->put('test-analysis/method', 'TestSampleAnalysisController@updateMethod');
    $router->post('test-analysis/report', 'TestSampleAnalysisController@createReport');

    $router->get('test-report', 'TestReportController@index');
    $router->put('test-report/report-available', 'TestReportController@setReportAvailable');
    $router->put('test-report/request-document', 'TestReportController@requestAdditionalDocument');
    $router->post('test-report/upload-document', 'TestReportController@uploadAdditionalDocument');
    $router->get('test-report/print', 'TestReportController@print');

    $router->get('test-role', 'TestRoleController@index');
    $router->get('test-unit', 'TestUnitController@index');
    $router->get('test-sample-condition', 'TestSampleConditionController@index');
    $router->get('test-sample-phase', 'TestSamplePhaseController@index');
    $router->get('test-sample-storage', 'TestSampleStorageController@index');
    $router->get('test-submission-status', 'TestSubmissionStatusController@index');
    $router->get('test-submission-sample-status', 'TestSubmissionSampleStatusController@index');
    $router->get('test-submission-sample-parameter-status', 'TestSubmissionSampleParameterStatusController@index');
});

