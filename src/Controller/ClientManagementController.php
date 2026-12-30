<?php

namespace App\Controller;

use App\Entity\Client;
use App\Entity\SiteActivity;
use App\Entity\User;
use App\Repository\ClientRepository;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\String\UnicodeString;
use App\Service\ImageUploader;

class ClientManagementController extends AbstractController
{
    #[Route('/clients', name: 'app_clients', methods: ['GET', 'POST'])]
    public function index(Request $request, ClientRepository $clients, UserRepository $users, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf, ImageUploader $images): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ASSISTANT');
        $errors = [];
        $form = ['name' => '', 'user_ids' => []];
        if ($request->isMethod('POST')) {
            $form['name'] = trim($request->request->getString('name'));
            $form['user_ids'] = $request->request->all('user_ids');
            if (!$csrf->isTokenValid(new CsrfToken('client_create', $request->request->getString('_token')))) $errors[] = 'Formulaire expiré. Rechargez la page.';
            if ($form['name'] === '' || (new UnicodeString($form['name']))->length() > 180) $errors[] = 'Saisissez un nom d’entreprise valide.';
            if ($clients->findOneBy(['name' => $form['name']])) $errors[] = 'Cette entreprise existe déjà.';
            $selectedUsers = $this->findEligibleAccounts($form['user_ids'], $users, null, $errors);
            if ($errors === []) {
                $client = new Client($form['name']);
                try { $client->setImagePath($images->store($request->files->get('photo'), 'clients')); }
                catch (\Throwable $exception) { $errors[] = $exception->getMessage(); }
            }
            if ($errors === []) {
                $em->persist($client);
                foreach ($selectedUsers as $user) $client->addUser($user);
                $em->persist(new SiteActivity('Création du client « '.$client->getName().' »', $this->getUser() instanceof User ? $this->getUser() : null));
                $em->flush();
                $this->addFlash('success', 'L’entreprise et ses comptes associés ont été enregistrés.');
                return $this->redirectToRoute('app_clients');
            }
        }

        return $this->render('clients.html.twig', [
            'clients' => $clients->findBy([], ['name' => 'ASC']),
            'availableAccounts' => array_values(array_filter($users->findAll(), static fn (User $user): bool => $user->isClientRole())),
            'errors' => $errors,
            'form' => $form,
        ]);
    }

    #[Route('/clients/{id}/modifier', name: 'app_client_modifier', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function update(int $id, Request $request, ClientRepository $clients, UserRepository $users, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf, ImageUploader $images): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ASSISTANT');
        $client = $clients->find($id) ?? throw $this->createNotFoundException();
        if (!$csrf->isTokenValid(new CsrfToken('client_edit_'.$id, $request->request->getString('_token')))) {
            $this->addFlash('error', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute('app_clients');
        }
        $name = trim($request->request->getString('name'));
        $errors = [];
        if ($name === '' || (new UnicodeString($name))->length() > 180) $errors[] = 'Saisissez un nom d’entreprise valide.';
        $duplicate = $clients->findOneBy(['name' => $name]);
        if ($duplicate && $duplicate->getId() !== $id) $errors[] = 'Cette entreprise existe déjà.';
        $selectedUsers = $this->findEligibleAccounts($request->request->all('user_ids'), $users, $client, $errors);
        if ($errors !== []) {
            foreach ($errors as $error) $this->addFlash('error', $error);
            return $this->redirectToRoute('app_clients');
        }

        foreach ($client->getUsers()->toArray() as $currentUser) {
            if (!in_array($currentUser, $selectedUsers, true)) $client->removeUser($currentUser);
        }
        $client->setName($name);
        try {
            $imagePath = $images->store($request->files->get('photo'), 'clients');
            if ($imagePath !== null) $client->setImagePath($imagePath);
        } catch (\Throwable $exception) {
            $this->addFlash('error', $exception->getMessage());
            return $this->redirectToRoute('app_clients');
        }
        foreach ($selectedUsers as $user) $client->addUser($user);
        $em->persist(new SiteActivity('Modification du client « '.$client->getName().' »', $this->getUser() instanceof User ? $this->getUser() : null));
        $em->flush();
        $this->addFlash('success', 'L’entreprise et ses comptes associés ont été mis à jour.');
        return $this->redirectToRoute('app_clients');
    }

    #[Route('/clients/{id}/supprimer', name: 'app_client_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(int $id, Request $request, ClientRepository $clients, EntityManagerInterface $em, CsrfTokenManagerInterface $csrf): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ASSISTANT');
        $client = $clients->find($id) ?? throw $this->createNotFoundException();
        if (!$csrf->isTokenValid(new CsrfToken('client_delete_'.$id, $request->request->getString('_token')))) {
            $this->addFlash('error', 'Le formulaire a expiré. Réessayez.');
            return $this->redirectToRoute('app_clients');
        }
        if (!$client->getProjects()->isEmpty()) {
            $this->addFlash('error', 'Cette entreprise a des projets. Supprimez ou réattribuez d’abord ses projets.');
            return $this->redirectToRoute('app_clients');
        }
        $name = $client->getName();
        foreach ($client->getUsers()->toArray() as $user) $client->removeUser($user);
        $em->remove($client);
        $em->persist(new SiteActivity('Suppression du client « '.$name.' »', $this->getUser() instanceof User ? $this->getUser() : null));
        $em->flush();
        $this->addFlash('success', 'Le client a été supprimé. Les comptes associés restent disponibles.');
        return $this->redirectToRoute('app_clients');
    }

    /** @param list<string> $ids @param list<string> $errors @return list<User> */
    private function findEligibleAccounts(array $ids, UserRepository $users, ?Client $client, array &$errors): array
    {
        $selected = [];
        foreach (array_unique($ids) as $id) {
            $user = $users->find((int) $id);
            if (!$user instanceof User || !$user->isClientRole() || ($user->getClient() !== null && $user->getClient() !== $client)) {
                $errors[] = 'Chaque compte sélectionné doit être un compte client libre ou déjà associé à cette entreprise.';
                continue;
            }
            $selected[] = $user;
        }
        return $selected;
    }
}
