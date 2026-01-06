<?php

namespace App\Controller;

use App\Entity\Counter;
use App\Entity\Product;
use App\Repository\CounterRepository;
use App\Repository\ProductRepository;
use App\Repository\WarehouseRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/inventory')]
#[IsGranted('ROLE_INVENTORY_VIEW')]
final class InventoryController extends AbstractController
{
    #[Route('', name: 'app_inventory_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('inventory/index.html.twig');
    }

    #[Route('/search', name: 'app_inventory_search', methods: ['POST'])]
    public function search(Request $request, ProductRepository $productRepository): JsonResponse
    {
        $query = trim($request->request->get('query', ''));
        
        if (empty($query)) {
            return $this->json(['success' => false, 'message' => 'لطفاً نام یا بارکد محصول را وارد کنید'], 400);
        }

        $products = $productRepository->searchByNameOrBarcode($query);

        $results = [];
        foreach ($products as $product) {
            $results[] = [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'barcode' => $product->getBarcode(),
                'sepidarId' => $product->getSepidarId(),
            ];
        }

        return $this->json([
            'success' => true,
            'products' => $results,
        ]);
    }

    #[Route('/product/{id}/history', name: 'app_inventory_product_history', methods: ['GET'])]
    public function getProductHistory(int $id, CounterRepository $counterRepository, ProductRepository $productRepository): JsonResponse
    {
        $product = $productRepository->find($id);
        
        if (!$product) {
            return $this->json(['success' => false, 'message' => 'محصول یافت نشد'], 404);
        }

        $counters = $counterRepository->findByProduct($id);
        $totalQuantity = $counterRepository->getTotalQuantityByProduct($id);

        $history = [];
        foreach ($counters as $counter) {
            $history[] = [
                'id' => $counter->getId(),
                'quantity' => $counter->getQuantity(),
                'warehouse' => [
                    'id' => $counter->getWarehouse()->getId(),
                    'name' => $counter->getWarehouse()->getName(),
                    'code' => $counter->getWarehouse()->getCode(),
                ],
                'user' => [
                    'id' => $counter->getUser()->getId(),
                    'username' => $counter->getUser()->getUserIdentifier(),
                    'displayName' => $counter->getUser()->getDisplayName(),
                ],
                'createdAt' => $counter->getCreatedAt()?->format('Y-m-d H:i:s'),
            ];
        }

        return $this->json([
            'success' => true,
            'product' => [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'barcode' => $product->getBarcode(),
            ],
            'history' => $history,
            'totalQuantity' => $totalQuantity,
        ]);
    }

    #[Route('/save-barcode', name: 'app_inventory_save_barcode', methods: ['POST'])]
    #[IsGranted('ROLE_INVENTORY_EDIT')]
    public function saveBarcode(Request $request, ProductRepository $productRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $productId = $request->request->get('productId');
        $barcode = trim($request->request->get('barcode', ''));

        if (empty($barcode)) {
            return $this->json(['success' => false, 'message' => 'بارکد نمی‌تواند خالی باشد'], 400);
        }

        $product = $productRepository->find($productId);
        if (!$product) {
            return $this->json(['success' => false, 'message' => 'محصول یافت نشد'], 404);
        }

        // بررسی یکتایی بارکد
        $existingProduct = $productRepository->findByBarcode($barcode);
        if ($existingProduct && $existingProduct->getId() !== $product->getId()) {
            return $this->json(['success' => false, 'message' => 'این بارکد قبلاً ثبت شده است'], 400);
        }

        $product->setBarcode($barcode);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'بارکد با موفقیت ثبت شد',
            'product' => [
                'id' => $product->getId(),
                'name' => $product->getName(),
                'barcode' => $product->getBarcode(),
            ],
        ]);
    }

    #[Route('/save-count', name: 'app_inventory_save_count', methods: ['POST'])]
    #[IsGranted('ROLE_INVENTORY_EDIT')]
    public function saveCount(Request $request, ProductRepository $productRepository, WarehouseRepository $warehouseRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $productId = $request->request->get('productId');
        $quantity = (int) $request->request->get('quantity');
        $warehouseCode = trim($request->request->get('warehouseCode', ''));

        if (empty($productId) || $quantity <= 0 || empty($warehouseCode)) {
            return $this->json(['success' => false, 'message' => 'لطفاً تمام فیلدها را پر کنید'], 400);
        }

        $product = $productRepository->find($productId);
        if (!$product) {
            return $this->json(['success' => false, 'message' => 'محصول یافت نشد'], 404);
        }

        $warehouse = $warehouseRepository->findOneBy(['code' => $warehouseCode]);
        if (!$warehouse) {
            return $this->json(['success' => false, 'message' => 'انبار یافت نشد'], 404);
        }

        $counter = new Counter();
        $counter->setProduct($product);
        $counter->setWarehouse($warehouse);
        $counter->setQuantity($quantity);
        $counter->setUser($this->getUser());

        $entityManager->persist($counter);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'شمارش با موفقیت ثبت شد',
            'counter' => [
                'id' => $counter->getId(),
                'quantity' => $counter->getQuantity(),
                'createdAt' => $counter->getCreatedAt()?->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    #[Route('/warehouses', name: 'app_inventory_warehouses', methods: ['GET'])]
    public function getWarehouses(WarehouseRepository $warehouseRepository): JsonResponse
    {
        $warehouses = $warehouseRepository->findAll();
        
        $results = [];
        foreach ($warehouses as $warehouse) {
            $results[] = [
                'id' => $warehouse->getId(),
                'name' => $warehouse->getName(),
                'code' => $warehouse->getCode(),
            ];
        }

        return $this->json([
            'success' => true,
            'warehouses' => $results,
        ]);
    }

    #[Route('/counter/{id}/delete', name: 'app_inventory_counter_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function deleteCounter(Request $request, int $id, CounterRepository $counterRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        // بررسی CSRF token (اختیاری - چون فقط admin می‌تواند حذف کند)
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete_counter', $token)) {
            return $this->json(['success' => false, 'message' => 'توکن نامعتبر است'], 403);
        }

        $counter = $counterRepository->find($id);
        
        if (!$counter) {
            return $this->json(['success' => false, 'message' => 'شمارش یافت نشد'], 404);
        }

        $productId = $counter->getProduct()->getId();
        
        $entityManager->remove($counter);
        $entityManager->flush();

        // محاسبه مجدد مجموع موجودی
        $totalQuantity = $counterRepository->getTotalQuantityByProduct($productId);

        return $this->json([
            'success' => true,
            'message' => 'شمارش با موفقیت حذف شد',
            'totalQuantity' => $totalQuantity,
        ]);
    }
}


