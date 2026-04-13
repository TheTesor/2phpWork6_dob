<?php

namespace App\Controller\Api;

use App\Entity\Note;
use App\Repository\NoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/notes')]
class NoteController extends AbstractController
{
    #[Route('', name: 'api_notes_list', methods: ['GET'])]
    #[OA\Get(
        summary: 'Get notes list',
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort', in: 'query', schema: new OA\Schema(type: 'string', enum: ['createdAt'])),
            new OA\Parameter(name: 'order', in: 'query', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'])),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'List of notes',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'id', type: 'integer', example: 1),
                            new OA\Property(property: 'title', type: 'string', example: 'My note'),
                            new OA\Property(property: 'content', type: 'string', example: 'Some content'),
                            new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
                        ],
                        type: 'object'
                    )
                )
            ),
        ]
    )]
    public function list(Request $request, NoteRepository $noteRepository): JsonResponse
    {
        $notes = $noteRepository->findByFilters(
            $request->query->get('search'),
            $request->query->get('sort'),
            $request->query->get('order')
        );

        return $this->json(array_map([$this, 'toArray'], $notes));
    }

    #[Route('/{id}', name: 'api_notes_show', methods: ['GET'])]
    #[OA\Get(
        summary: 'Get one note',
        responses: [
            new OA\Response(
                response: 200,
                description: 'One note',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 1),
                        new OA\Property(property: 'title', type: 'string', example: 'My note'),
                        new OA\Property(property: 'content', type: 'string', example: 'Some content'),
                        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
                    ],
                    type: 'object'
                )
            ),
            new OA\Response(response: 404, description: 'Note not found'),
        ]
    )]
    public function show(?Note $note): JsonResponse
    {
        if ($note === null) {
            return $this->json(['error' => 'Note not found.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->toArray($note));
    }

    #[Route('', name: 'api_notes_create', methods: ['POST'])]
    #[OA\Post(
        summary: 'Create note',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'My note'),
                    new OA\Property(property: 'content', type: 'string', example: 'Some content'),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Created'),
            new OA\Response(response: 400, description: 'Validation or JSON error'),
        ]
    )]
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator
    ): JsonResponse {
        $payload = $this->decodeRequestJson($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        $note = new Note();
        $note->setTitle((string) ($payload['title'] ?? ''));
        $note->setContent((string) ($payload['content'] ?? ''));

        $errors = $validator->validate($note);
        if (\count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $entityManager->persist($note);
        $entityManager->flush();

        return $this->json($this->toArray($note), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_notes_update', methods: ['PUT'])]
    #[OA\Put(
        summary: 'Update note',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'Updated title'),
                    new OA\Property(property: 'content', type: 'string', example: 'Updated content'),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Updated'),
            new OA\Response(response: 400, description: 'Validation or JSON error'),
            new OA\Response(response: 404, description: 'Note not found'),
        ]
    )]
    public function update(
        Request $request,
        ?Note $note,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator
    ): JsonResponse {
        if ($note === null) {
            return $this->json(['error' => 'Note not found.'], Response::HTTP_NOT_FOUND);
        }

        $payload = $this->decodeRequestJson($request);
        if ($payload instanceof JsonResponse) {
            return $payload;
        }

        $note->setTitle((string) ($payload['title'] ?? ''));
        $note->setContent((string) ($payload['content'] ?? ''));

        $errors = $validator->validate($note);
        if (\count($errors) > 0) {
            return $this->validationErrorResponse($errors);
        }

        $entityManager->flush();

        return $this->json($this->toArray($note));
    }

    #[Route('/{id}', name: 'api_notes_delete', methods: ['DELETE'])]
    #[OA\Delete(
        summary: 'Delete note',
        responses: [
            new OA\Response(response: 204, description: 'Deleted'),
            new OA\Response(response: 404, description: 'Note not found'),
        ]
    )]
    public function delete(?Note $note, EntityManagerInterface $entityManager): JsonResponse
    {
        if ($note === null) {
            return $this->json(['error' => 'Note not found.'], Response::HTTP_NOT_FOUND);
        }

        $entityManager->remove($note);
        $entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array<string, mixed>|JsonResponse
     */
    private function decodeRequestJson(Request $request): array|JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->json(['error' => 'Invalid JSON body.'], Response::HTTP_BAD_REQUEST);
        }

        if (!\is_array($payload)) {
            return $this->json(['error' => 'JSON body must be an object.'], Response::HTTP_BAD_REQUEST);
        }

        return $payload;
    }

    private function validationErrorResponse(ConstraintViolationListInterface $errors): JsonResponse
    {
        $messages = [];
        foreach ($errors as $error) {
            $messages[] = [
                'field' => $error->getPropertyPath(),
                'message' => $error->getMessage(),
            ];
        }

        return $this->json(['errors' => $messages], Response::HTTP_BAD_REQUEST);
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Note $note): array
    {
        return [
            'id' => $note->getId(),
            'title' => $note->getTitle(),
            'content' => $note->getContent(),
            'createdAt' => $note->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }
}
