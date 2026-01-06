<?php

namespace App\Controller;

use App\Entity\Product;
use App\Form\ProductType;
use App\Repository\CounterRepository;
use App\Repository\ProductRepository;
use App\Repository\WarehouseRepository;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/product')]
#[IsGranted('ROLE_PRODUCT_VIEW')]
final class ProductController extends AbstractController
{
    #[Route(name: 'app_product_index', methods: ['GET'])]
    public function index(Request $request, ProductRepository $productRepository, CounterRepository $counterRepository): Response
    {
        $search = $request->query->get('search', '');
        $page = max(1, (int) $request->query->get('page', 1));
        $perPage = 20;

        $queryBuilder = $productRepository->createQueryBuilder('p');
        
        if (!empty($search)) {
            $queryBuilder
                ->where('p.name LIKE :search OR p.barcode LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }
        
        $queryBuilder->orderBy('p.id', 'DESC');
        
        $totalProducts = count($queryBuilder->getQuery()->getResult());
        $totalPages = ceil($totalProducts / $perPage);
        
        $queryBuilder
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);
        
        $products = $queryBuilder->getQuery()->getResult();
        
        // محاسبه تعداد شمارش برای هر محصول
        $productCounts = [];
        foreach ($products as $product) {
            $productCounts[$product->getId()] = $counterRepository->getTotalQuantityByProduct($product->getId());
        }
        
        return $this->render('product/index.html.twig', [
            'products' => $products,
            'productCounts' => $productCounts,
            'search' => $search,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalProducts' => $totalProducts,
            'perPage' => $perPage,
        ]);
    }

    #[Route('/import', name: 'app_product_import', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_PRODUCT_IMPORT_EXPORT')]
    public function import(Request $request, EntityManagerInterface $entityManager, ProductRepository $productRepository): Response
    {
        if ($request->isMethod('POST')) {
            $file = $request->files->get('excel_file');
            
            if (!$file) {
                $this->addFlash('error', 'لطفاً فایل اکسل را انتخاب کنید');
                return $this->redirectToRoute('app_product_import');
            }

            try {
                $spreadsheet = IOFactory::load($file->getPathname());
                $worksheet = $spreadsheet->getActiveSheet();
                $rows = $worksheet->toArray();

                // پیدا کردن هدرها
                $headers = array_shift($rows);
                $nameIndex = array_search('نام', $headers);
                $sepidarIdIndex = array_search('شناسه سپیدار', $headers);
                $barcodeIndex = array_search('بارکد', $headers);

                if ($nameIndex === false || $sepidarIdIndex === false) {
                    $this->addFlash('error', 'ستون‌های "نام" و "شناسه سپیدار" الزامی هستند');
                    return $this->redirectToRoute('app_product_import');
                }

                $imported = 0;
                $updated = 0;
                $skipped = 0;
                $errors = [];

                foreach ($rows as $index => $row) {
                    if (empty($row[$nameIndex]) || empty($row[$sepidarIdIndex])) {
                        continue;
                    }

                    $name = trim($row[$nameIndex]);
                    $sepidarId = (int) $row[$sepidarIdIndex];
                    $barcode = ($barcodeIndex !== false && isset($row[$barcodeIndex])) ? trim($row[$barcodeIndex]) : null;

                    $rowNumber = $index + 2; // because header is row 1

                    // بررسی وجود محصول با شناسه سپیدار
                    $product = $productRepository->findOneBy(['sepidarId' => $sepidarId]);

                    // اگر بارکد وارد شده و متعلق به محصول دیگری باشد، رد شود
                    if ($barcode) {
                        $existingProduct = $productRepository->findByBarcode($barcode);
                        if ($existingProduct && (!$product || $existingProduct->getId() !== $product->getId())) {
                            $skipped++;
                            $errors[] = sprintf('ردیف %d: بارکد "%s" تکراری (محصول: %s)', $rowNumber, $barcode, $existingProduct->getName());
                            continue;
                        }
                    }
                    
                    if (!$product) {
                        $product = new Product();
                        $product->setName($name);
                        $product->setSepidarId($sepidarId);
                        if ($barcode) {
                                $product->setBarcode($barcode);
                        }
                        $entityManager->persist($product);
                        $imported++;
                    } else {
                        // به‌روزرسانی محصول موجود
                        $product->setName($name);
                        if ($barcode && !$product->getBarcode()) {
                                $product->setBarcode($barcode);
                        }
                        $updated++;
                    }
                }

                $entityManager->flush();

                $summary = sprintf('%d محصول جدید اضافه شد، %d محصول به‌روزرسانی شد، %d ردیف رد شد', $imported, $updated, $skipped);
                $this->addFlash('success', $summary);
                if (!empty($errors)) {
                    $this->addFlash('warning', implode(' | ', $errors));
                }
                return $this->redirectToRoute('app_product_index');

            } catch (\Exception $e) {
                $this->addFlash('error', 'خطا در خواندن فایل: ' . $e->getMessage());
            }
        }

        return $this->render('product/import.html.twig');
    }

    #[Route('/export', name: 'app_product_export', methods: ['GET'])]
    #[IsGranted('ROLE_PRODUCT_IMPORT_EXPORT')]
    public function export(ProductRepository $productRepository, CounterRepository $counterRepository, WarehouseRepository $warehouseRepository): Response
    {
        $products = $productRepository->findAll();
        $warehouses = $warehouseRepository->findAll();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // تنظیم هدرها
        $headers = ['شناسه', 'نام محصول', 'بارکد', 'شناسه سپیدار'];
        foreach ($warehouses as $warehouse) {
            $headers[] = 'تعداد - ' . $warehouse->getName() . ' (' . $warehouse->getCode() . ')';
        }
        $headers[] = 'مجموع موجودی';

        $col = 1;
        foreach ($headers as $header) {
            $cellCoordinate = Coordinate::stringFromColumnIndex($col) . '1';
            $sheet->setCellValue($cellCoordinate, $header);
            $col++;
        }

        // پر کردن داده‌ها
        $row = 2;
        foreach ($products as $product) {
            $col = 1;
            
            // شناسه محصول - به صورت text
            $cellCoordinate = Coordinate::stringFromColumnIndex($col++) . $row;
            $sheet->setCellValueExplicit($cellCoordinate, (string)$product->getId(), DataType::TYPE_STRING);
            
            // نام محصول
            $cellCoordinate = Coordinate::stringFromColumnIndex($col++) . $row;
            $sheet->setCellValue($cellCoordinate, $product->getName());
            
            // بارکد - به صورت text
            $cellCoordinate = Coordinate::stringFromColumnIndex($col++) . $row;
            $barcode = $product->getBarcode() ?? '';
            $sheet->setCellValueExplicit($cellCoordinate, $barcode, DataType::TYPE_STRING);
            
            // شناسه سپیدار - به صورت text
            $cellCoordinate = Coordinate::stringFromColumnIndex($col++) . $row;
            $sheet->setCellValueExplicit($cellCoordinate, (string)$product->getSepidarId(), DataType::TYPE_STRING);

            $totalQuantity = 0;
            foreach ($warehouses as $warehouse) {
                $quantity = $counterRepository->createQueryBuilder('c')
                    ->select('SUM(c.quantity)')
                    ->where('c.product = :product')
                    ->andWhere('c.warehouse = :warehouse')
                    ->setParameter('product', $product)
                    ->setParameter('warehouse', $warehouse)
                    ->getQuery()
                    ->getSingleScalarResult() ?? 0;
                
                // تعداد - به صورت text
                $cellCoordinate = Coordinate::stringFromColumnIndex($col++) . $row;
                $sheet->setCellValueExplicit($cellCoordinate, (string)$quantity, DataType::TYPE_STRING);
                $totalQuantity += $quantity;
            }

            // مجموع موجودی - به صورت text
            $cellCoordinate = Coordinate::stringFromColumnIndex($col++) . $row;
            $sheet->setCellValueExplicit($cellCoordinate, (string)$totalQuantity, DataType::TYPE_STRING);
            $row++;
        }

        // تنظیم عرض ستون‌ها و فرمت text برای ستون‌های عددی
        $col = 1;
        // شناسه محصول
        $columnLetter = Coordinate::stringFromColumnIndex($col++);
        $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        $sheet->getStyle($columnLetter . '2:' . $columnLetter . ($row - 1))->getNumberFormat()->setFormatCode('@');
        
        // نام محصول
        $columnLetter = Coordinate::stringFromColumnIndex($col++);
        $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        
        // بارکد
        $columnLetter = Coordinate::stringFromColumnIndex($col++);
        $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        $sheet->getStyle($columnLetter . '2:' . $columnLetter . ($row - 1))->getNumberFormat()->setFormatCode('@');
        
        // شناسه سپیدار
        $columnLetter = Coordinate::stringFromColumnIndex($col++);
        $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        $sheet->getStyle($columnLetter . '2:' . $columnLetter . ($row - 1))->getNumberFormat()->setFormatCode('@');
        
        // تعداد هر انبار
        foreach ($warehouses as $warehouse) {
            $columnLetter = Coordinate::stringFromColumnIndex($col++);
            $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
            $sheet->getStyle($columnLetter . '2:' . $columnLetter . ($row - 1))->getNumberFormat()->setFormatCode('@');
        }
        
        // مجموع موجودی
        $columnLetter = Coordinate::stringFromColumnIndex($col++);
        $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
        $sheet->getStyle($columnLetter . '2:' . $columnLetter . ($row - 1))->getNumberFormat()->setFormatCode('@');

        // ایجاد فایل
        $writer = new Xlsx($spreadsheet);
        $fileName = 'products_export_' . date('Y-m-d_His') . '.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), 'export_');
        $writer->save($tempFile);

        $response = new Response(file_get_contents($tempFile));
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $fileName
        ));

        unlink($tempFile);

        return $response;
    }

    #[Route('/new', name: 'app_product_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_PRODUCT_MANAGE')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $product = new Product();
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($product);
            $entityManager->flush();

            return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('product/new.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_product_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Product $product): Response
    {
        return $this->render('product/show.html.twig', [
            'product' => $product,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_product_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_PRODUCT_MANAGE')]
    public function edit(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('product/edit.html.twig', [
            'product' => $product,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_product_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_PRODUCT_MANAGE')]
    public function delete(Request $request, Product $product, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$product->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($product);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_product_index', [], Response::HTTP_SEE_OTHER);
    }
}
