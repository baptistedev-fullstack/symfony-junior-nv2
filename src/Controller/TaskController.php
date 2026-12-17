<?php

namespace App\Controller;

use App\Entity\Task;
use App\Form\TaskType;
use App\Repository\TaskRepository;
use App\Task\ListView;
use App\Task\TaskData;
use App\Task\TaskFilter;
use App\Task\TaskSort;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

final class TaskController extends AbstractController
{
    /** Neuf chiffres au plus : PostgreSQL répondrait par une erreur à un nombre plus grand que sa colonne. */
    private const ID = '[1-9]\d{0,8}';

    private const GONE = 'Cette tâche n\'existe plus.';

    public function __construct(
        private readonly TaskRepository $tasks,
        private readonly EntityManagerInterface $entityManager,
        private readonly FormFactoryInterface $formFactory,
    ) {
    }

    #[Route('/', name: 'app_task_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        #[MapQueryParameter('etat')] TaskFilter $filter = TaskFilter::All,
        #[MapQueryParameter('tri')] TaskSort $sort = TaskSort::Recent,
    ): Response {
        $data = new TaskData();
        $form = $this->handleTaskForm($request, 'task', $data);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist(new Task((string) $data->title, new DatePoint()));
            $this->entityManager->flush();

            return $this->changed($request, $this->listView($filter, $sort), 'Tâche ajoutée.', emptyForm: $this->createTaskForm('task', new TaskData()));
        }

        return $this->render('task/index.html.twig', ['view' => $this->listView($filter, $sort), 'form' => $form]);
    }

    /**
     * Reçoit l'état voulu, et non l'ordre de l'inverser : un double clic n'annule rien.
     */
    #[Route('/taches/{id}/etat', name: 'app_task_state', requirements: ['id' => self::ID], methods: ['POST'])]
    public function state(
        Request $request,
        int $id,
        #[MapQueryParameter('etat')] TaskFilter $filter = TaskFilter::All,
        #[MapQueryParameter('tri')] TaskSort $sort = TaskSort::Recent,
    ): Response {
        $this->denyForgedRequest($request);

        // get() répond lui-même 400 à un tableau.
        $done = match ($request->getPayload()->get('done')) {
            '1' => true,
            '0' => false,
            default => throw new BadRequestHttpException('État inconnu.'),
        };

        $task = $this->tasks->find($id);
        if (null === $task) {
            return $this->changed($request, $this->listView($filter, $sort), self::GONE, Response::HTTP_NOT_FOUND);
        }

        $task->markAs($done);
        $this->entityManager->flush();

        return $this->changed($request, $this->listView($filter, $sort), $done ? 'Tâche terminée.' : 'Tâche à refaire.');
    }

    #[Route('/taches/{id}/modifier', name: 'app_task_edit', requirements: ['id' => self::ID], methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        int $id,
        #[MapQueryParameter('etat')] TaskFilter $filter = TaskFilter::All,
        #[MapQueryParameter('tri')] TaskSort $sort = TaskSort::Recent,
    ): Response {
        $task = $this->tasks->find($id);
        if (null === $task) {
            if ($request->isMethodSafe()) {
                throw $this->createNotFoundException(self::GONE);
            }

            return $this->changed($request, $this->listView($filter, $sort), self::GONE, Response::HTTP_NOT_FOUND);
        }

        $data = new TaskData();
        $data->title = $task->getTitle();
        $form = $this->handleTaskForm($request, 'edit', $data);

        if ($form->isSubmitted() && $form->isValid()) {
            $task->rename((string) $data->title);
            $this->entityManager->flush();

            return $this->changed($request, $this->listView($filter, $sort), 'Tâche modifiée.');
        }

        return $this->render('task/edit.html.twig', ['view' => $this->listView($filter, $sort), 'task' => $task, 'form' => $form]);
    }

    #[Route('/taches/{id}/supprimer', name: 'app_task_delete', requirements: ['id' => self::ID], methods: ['POST'])]
    public function delete(
        Request $request,
        int $id,
        #[MapQueryParameter('etat')] TaskFilter $filter = TaskFilter::All,
        #[MapQueryParameter('tri')] TaskSort $sort = TaskSort::Recent,
    ): Response {
        $this->denyForgedRequest($request);

        $task = $this->tasks->find($id);
        if (null === $task) {
            return $this->changed($request, $this->listView($filter, $sort), self::GONE, Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($task);
        $this->entityManager->flush();

        return $this->changed($request, $this->listView($filter, $sort), 'Tâche supprimée.');
    }

    /**
     * La seule réponse à une action traitée : retour à la même vue, avec un message.
     * Turbo reçoit seulement les morceaux de page à remplacer ; sans JavaScript, le navigateur est redirigé.
     *
     * @param int                          $status    Statut du flux ; la redirection reste un 303
     * @param FormInterface<TaskData>|null $emptyForm Remplace le formulaire d'ajout dans le flux
     */
    private function changed(Request $request, ListView $view, string $message, int $status = Response::HTTP_OK, ?FormInterface $emptyForm = null): Response
    {
        if (TurboBundle::STREAM_FORMAT === $request->getPreferredFormat()) {
            $request->setRequestFormat(TurboBundle::STREAM_FORMAT);

            return $this->render('task/changed.stream.html.twig', ['view' => $view, 'message' => $message, 'form' => $emptyForm], new Response(status: $status));
        }

        $this->addFlash('notice', $message);

        return $this->redirectToRoute('app_task_index', $view->query(), Response::HTTP_SEE_OTHER);
    }

    private function listView(TaskFilter $filter, TaskSort $sort): ListView
    {
        return new ListView($this->tasks->findList($filter, $sort), $this->tasks->countTodo(), $filter, $sort);
    }

    /**
     * Le nom distingue l'ajout (« task ») de la modification (« edit ») : les deux formulaires peuvent être sur la même page.
     *
     * @return FormInterface<TaskData>
     */
    private function createTaskForm(string $name, TaskData $data): FormInterface
    {
        return $this->formFactory->createNamed($name, TaskType::class, $data);
    }

    /**
     * @return FormInterface<TaskData>
     */
    private function handleTaskForm(Request $request, string $name, TaskData $data): FormInterface
    {
        $form = $this->createTaskForm($name, $data);
        $form->handleRequest($request);
        // Un POST sans formulaire n'est pas « soumis » pour Symfony : on le traite comme un envoi vide (422).
        if ($request->isMethod('POST') && !$form->isSubmitted()) {
            $form->submit(null);
        }

        return $form;
    }

    /**
     * Ne pas remplacer par l'attribut #[IsCsrfTokenValid] : il vient de symfony/security-http.
     * Sans SecurityBundle, PHP l'ignore en silence et toutes les requêtes passent.
     */
    private function denyForgedRequest(Request $request): void
    {
        if (!$this->isCsrfTokenValid('task', $request->getPayload()->getString('_csrf_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
