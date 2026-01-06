<?php

namespace App\Controller;

use App\Entity\Counter;
use App\Form\CounterType;
use App\Repository\CounterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/counter')]
final class CounterController extends AbstractController
{
    #[Route(name: 'app_counter_index', methods: ['GET'])]
    public function index(CounterRepository $counterRepository): Response
    {
        return $this->render('counter/index.html.twig', [
            'counters' => $counterRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_counter_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $counter = new Counter();
        $form = $this->createForm(CounterType::class, $counter);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($counter);
            $entityManager->flush();

            return $this->redirectToRoute('app_counter_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('counter/new.html.twig', [
            'counter' => $counter,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_counter_show', methods: ['GET'])]
    public function show(Counter $counter): Response
    {
        return $this->render('counter/show.html.twig', [
            'counter' => $counter,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_counter_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Counter $counter, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CounterType::class, $counter);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_counter_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('counter/edit.html.twig', [
            'counter' => $counter,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_counter_delete', methods: ['POST'])]
    public function delete(Request $request, Counter $counter, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$counter->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($counter);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_counter_index', [], Response::HTTP_SEE_OTHER);
    }
}
