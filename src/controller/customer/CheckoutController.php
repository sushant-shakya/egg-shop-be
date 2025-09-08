<?php

namespace App\controller\customer;

use App\controller\AuthenticationController;
use App\controller\BaseController;
use App\db\Database;
use App\dto\CartDetail;
use App\mapper\impl\ProductDetailMapper;
use App\mapper\impl\ProductMapper;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Latte\Engine;

class CheckoutController extends BaseController
{
    public function __construct(Engine $latte, Database $database)
    {
        parent::__construct($latte, $database);
    }


    function checkout(): void
    {
        try {
            $auth = new AuthenticationController($this->latte, $this->database);

            if (!$auth->isLoggedIn()) {
                $this->redirect("login");
                return;
            }

            if (!isset($_SESSION['cart'])) {
                $this->redirect();
                return;
            }

            $cart = $_SESSION['cart'];

            $cartDetails = [];
            $grandTotal = 0;

            foreach ($cart as $productDetailId => $quantity) {

                $cartDetail = new CartDetail();
                $cartDetail->setQuantity($quantity);
                $cartDetail->setId($productDetailId);

                $bookDetail = $this->database->queryOne("SELECT * FROM product_details WHERE id=$productDetailId", new ProductDetailMapper());
                $title = $bookDetail->title;
                $cartDetail->setTitle($title);
                $totalAmount = $bookDetail->price * $quantity;
                $grandTotal += $totalAmount;
                $cartDetail->setTotalAmount($totalAmount);
                array_push($cartDetails, $cartDetail);
            }

            $products = [];
            foreach ($cartDetails as $cartDetail) {
                $specificProducts = $this->database->queryAll("SELECT * FROM products WHERE product_detail_id={$cartDetail->getId()} AND status='AVAILABLE' LIMIT {$cartDetail->getQuantity()}", new ProductMapper());

                foreach ($specificProducts as $specificProduct) {
                    array_push($products, $specificProduct);
                }
            }

            $paymentId = $this->updateProductInventory($products, $grandTotal);


            $this->callKhalti($paymentId);

            if (isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

        } catch (Exception $e) {
            error_log($e->getMessage());
            $this->redirect("500");
        }
    }

    public function updateProductInventory(array $products, float|int $grandTotal): int
    {
        foreach ($products as $product) {
            $this->database->query("UPDATE products SET status='SOLD' WHERE id=%d", [$product->getId()]);
        }

        $paymentId = $this->database->queryWithId("INSERT into payments(total_cost,user_id) VALUES(%d,%d)", [$grandTotal, $_SESSION['user']->getId()]);

        foreach ($products as $product) {
            $this->database->query("INSERT INTO payment_details(product_id, payment_id) VALUES(%d,%d)", [$product->getId(), $paymentId]);
        }

        return $paymentId;
    }

    public function callKhalti($paymentId): void
    {
        $curl = curl_init();
        $user = $_SESSION['user'];

        $cart = $_SESSION['cart'];

        $cartDetails = [];
        $grandTotal = 0;

        foreach ($cart as $productDetailId => $quantity) {

            $cartDetail = new CartDetail();
            $cartDetail->setQuantity($quantity);
            $cartDetail->setId($productDetailId);

            $bookDetail = $this->database->queryOne("SELECT * FROM product_details WHERE id=$productDetailId", new ProductDetailMapper());
            $title = $bookDetail->title;
            $cartDetail->setTitle($title);
            $totalAmount = $bookDetail->price * $quantity;
            $grandTotal += $totalAmount;
            $cartDetail->setTotalAmount($totalAmount);
            array_push($cartDetails, $cartDetail);
        }

        $customerDetail = [
            "name" => $user->firstName . ' ' . $user->lastName,
            "email" => $user->email,
            "phone" => "",
        ];

        $products = [];

        foreach ($cartDetails as $product) {

            $salesProduct = [
                'identity' => $product->id,
                'name' => $product->title,
                'total_price' => $product->totalAmount * 100,
                'unit_price' => $product->totalAmount * 100,
                'quantity' => $product->quantity
            ];
            array_push($products, $salesProduct);
        }
        $response = $this->sendRequest($grandTotal, $paymentId, $customerDetail, $products);

        if ($response && isset($response['payment_url'])) {
            header("Location: " . $response['payment_url']);
            $_SESSION['cart'] = [];
            exit;
        } else {
            echo "Payment initiation failed. Please try again.";
        }
    }

    public function sendRequest(float|int $grandTotal, string|int $paymentId, array $customerDetail, array $products): ?array
    {
        $client = new Client();

        $request = [
            "return_url" => "http://127.0.0.1:9900/success",
            "website_url" => "http://127.0.0.1:9900",
            "amount" => $grandTotal * 100,
            "purchase_order_id" => "TXN-" . $paymentId,
            "purchase_order_name" => "PRODUCT_SALES",
            "customer_info" => $customerDetail,
            "product_details" => $products,
            "merchant_username" => "asd",
            "merchant_extra" => ""
        ];

        try {
            $khaltiKey = $_ENV['KHALTI_KEY'] ?? null;
            if (!$khaltiKey) {
                throw new \RuntimeException("KHALTI_KEY not set in environment.");
            }

            $response = $client->post('https://dev.khalti.com/api/v2/epayment/initiate/', [
                'headers' => [
                    'Authorization' => 'Key ' . $khaltiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $request, // Guzzle encodes automatically
                'timeout' => 30,   // seconds
                'verify' => false
            ]);

            return json_decode($response->getBody()->getContents(), true);

        } catch (GuzzleException $e) {
            error_log("Khalti Request Failed: " . $e->getMessage());
            return null;
        } catch (\Throwable $e) {
            error_log("Unexpected Error: " . $e->getMessage());
            return null;
        }
    }
}
