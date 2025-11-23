<?php

use Wms\Crm\Models\Document;
use Wms\Crm\Models\Order;
use Wms\Crm\Components\OrderSearch;
use Wms\Crm\Models\OrderWorkers;
use Wms\Crm\Classes\DadataController;
use Cms\Classes\ComponentManager;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use RainLab\User\Facades\Auth;

Route::post('api/dadata-suggestions/suggest/address', function (Request $request) {
    /*
	if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
		http_response_code(403);
		exit('Access denied');
	}
	*/

	$data = json_decode(file_get_contents('php://input'), true);
	$query = $data['query'] ?? '';
	$type = $data['type'] ?? 'address';

	$dadata_token = env('DADATA_TOKEN');

	$url = "https://suggestions.dadata.ru/suggestions/api/4_1/rs/suggest/$type";
	$options = [
		'http' => [
			'method' => 'POST',
			'header' => "Content-Type: application/json\r\n" .
						"Accept: application/json\r\n" .
						"Authorization: Token $dadata_token\r\n",
			'content' => json_encode(['query' => $query, 'count' => 5])
		]
	];

	$context = stream_context_create($options);
	$response = file_get_contents($url, false, $context);

	if ($response === false) {
		http_response_code(500);
		echo json_encode(['error' => 'DaData API error']);
		exit;
	}

	echo $response;

});

Route::post('api/dadata-suggestions/suggest/party', function (Request $request) {
    /*
	if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
		http_response_code(403);
		exit('Access denied');
	}
	*/

	$data = json_decode(file_get_contents('php://input'), true);
	$query = $data['query'] ?? '';
	$type = $data['type'] ?? 'party';

	$dadata_token = env('DADATA_TOKEN');

	$url = "https://suggestions.dadata.ru/suggestions/api/4_1/rs/suggest/$type";
	$options = [
		'http' => [
			'method' => 'POST',
			'header' => "Content-Type: application/json\r\n" .
						"Accept: application/json\r\n" .
						"Authorization: Token $dadata_token\r\n",
			'content' => json_encode(['query' => $query, 'count' => 5])
		]
	];

	$context = stream_context_create($options);
	$response = file_get_contents($url, false, $context);

	if ($response === false) {
		http_response_code(500);
		echo json_encode(['error' => 'DaData API error']);
		exit;
	}

	echo $response;

});

Route::post('/order-search', function () {
	
    $component = ComponentManager::instance()->makeComponent(
        OrderSearch::class,
        null, // Без привязки к странице
        [],   // Параметры компонента
        ['orderSearch' => 'OrderSearch'] // Имя компонента
    );


    return $component->onGetLastOrderByAddress();
});

Route::post('api/dadata-suggestions/suggest/bank', function (Request $request) {
    /*
	if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
		http_response_code(403);
		exit('Access denied');
	}
	*/

	$data = json_decode(file_get_contents('php://input'), true);
	$query = $data['query'] ?? '';
	$type = $data['type'] ?? 'bank';

	$dadata_token = env('DADATA_TOKEN');

	$url = "https://suggestions.dadata.ru/suggestions/api/4_1/rs/suggest/$type";
	$options = [
		'http' => [
			'method' => 'POST',
			'header' => "Content-Type: application/json\r\n" .
						"Accept: application/json\r\n" .
						"Authorization: Token $dadata_token\r\n",
			'content' => json_encode(['query' => $query, 'count' => 5])
		]
	];

	$context = stream_context_create($options);
	$response = file_get_contents($url, false, $context);

	if ($response === false) {
		http_response_code(500);
		echo json_encode(['error' => 'DaData API error']);
		exit;
	}

	echo $response;

});

Route::get('/download-file/{name}', '\Wms\Crm\Classes\DownloadController@download');

Route::get('/add-worker-to-order/{order_id}/{worker_id}', function ($order_id, $worker_id) {
    OrderWorkers::create([
        'order_id' => $order_id,
        'worker_id' => $worker_id
    ]);
    return Redirect::to('/confirm-order/' . $order_id);
});

Route::get('/search/clients', function () {
    $postQuery = input('query');

    $code = substr($postQuery,1,3);
    $region = substr($postQuery,4,3);
    $userCode = substr($postQuery,7,2) .'-'.substr($postQuery,9,2);
    $processedNumber = "+7 ({$code}) {$region}-{$userCode}";

    $orders = Order::where('phone', 'LIKE', '%' . $processedNumber . '%')
        ->orWhere('name', 'LIKE', '%' . input('query') . '%')
        ->with('detail')
        ->with('address')
        ->whereCompanyId(input('i'))
        ->get();
    return response()->json($orders, 200);
});

//для загрузки со страницы история документов
Route::middleware(['web', 'RainLab\User\Classes\AuthMiddleware'])->get('/downloadDocs/{document_id}/', function (int $document_id) {
    $user = Auth::getUser();
    $document = Document::where('user_id', $user->id)->where('id', $document_id)->first();
    if (!$document) {
        abort(403, 'Страница не существует');
    }
    $documentName = $document->getTypeText() . '_' . $document->number . '-' . $document->created_at->format('d-m-Y') . '.' . $document->type;
    return Response::download($document->link, $documentName);
});

//для загрузки выставленых счётов со страницы списка заказов
Route::middleware(['web', 'RainLab\User\Classes\AuthMiddleware'])->get('/downloadBill/{order_id}/', function (int $order_id) {
    $user = Auth::getUser();
    $document = Document::where('user_id', $user->id)->where('order_id', $order_id)->latest('id')->first();
    if (!$document) {
        abort(403, 'Страница не существует');
    }
    $documentName = $document->getTypeText() . '_' . $document->number . '-' . $document->created_at->format('d-m-Y') . '.' . $document->type;
    return Response::download($document->link, $documentName);
});
