<?php

namespace App\Controller;

use App\Entity\Book;
use App\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/books')]
class ApiBookController extends AbstractController
{
    #[Route('', methods: ['GET'])]
    public function index(BookRepository $bookRepository): JsonResponse
    {
        return $this->json($bookRepository->findAll(), Response::HTTP_OK, [], [
            'groups' => ['book:read']
        ]);
    }

    #[Route('/{id}', methods: ['GET'])]
    public function show(?Book $book): JsonResponse
    {
        if (!$book) {
            return $this->json(['message' => 'Livre non trouvé'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($book, Response::HTTP_OK, [], [
            'groups' => ['book:read']
        ]);
    }

    #[Route('', methods: ['POST'])]
    public function create(
        Request $request,
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        $book = $serializer->deserialize($request->getContent(), Book::class, 'json');

        $errors = $validator->validate($book);
        if (count($errors) > 0) {
            return $this->json((string) $errors, Response::HTTP_BAD_REQUEST);
        }

        $entityManager->persist($book);
        $entityManager->flush();

        return $this->json($book, Response::HTTP_CREATED, [], [
            'groups' => ['book:read']
        ]);
    }

    #[Route('/{id}', methods: ['PUT'])]
    public function update(
        ?Book $book,
        Request $request,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$book) {
            return $this->json(['message' => 'Livre non trouvé'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        $book->setTitle($data['title'] ?? $book->getTitle());
        $book->setAuthor($data['author'] ?? $book->getAuthor());
        $book->setIsbn($data['isbn'] ?? $book->getIsbn());

        if (!empty($data['publishedAt'])) {
            $book->setPublishedAt(new \DateTime($data['publishedAt']));
        }

        $errors = $validator->validate($book);
        if (count($errors) > 0) {
            return $this->json((string) $errors, Response::HTTP_BAD_REQUEST);
        }

        $entityManager->flush();

        return $this->json($book, Response::HTTP_OK, [], [
            'groups' => ['book:read']
        ]);
    }

    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(?Book $book, EntityManagerInterface $entityManager): JsonResponse
    {
        if (!$book) {
            return $this->json(['message' => 'Livre non trouvé'], Response::HTTP_NOT_FOUND);
        }

        $entityManager->remove($book);
        $entityManager->flush();

        return $this->json(['message' => 'Livre supprimé'], Response::HTTP_OK);
    }
}
