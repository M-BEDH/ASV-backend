<?php

namespace App\Tests\Controller;

// CRUD staff (/api/users) — jusqu'ici non couvert par des tests, alors que PUT est désormais
// utilisé par l'écran Équipe (modification d'un collaborateur, jusque-là possible uniquement en création/suppression).
final class UserApiControllerTest extends ApiTestCase
{
    public function testCreateAsResponsable(): void
    {
        $responsable = $this->createResponsable();
        $token = $this->getToken($responsable->getEmail());

        $data = $this->request('POST', '/api/users', [
            'name' => 'Nouvel Assistant', 'email' => 'assistant-new@test.com', 'role' => 'assistant',
        ], $token);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('assistant', $data['role']);
        self::assertTrue($data['pending']);
    }

    public function testCreateAsVetForbidden(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $this->request('POST', '/api/users', [
            'name' => 'X', 'email' => 'x@test.com', 'role' => 'assistant',
        ], $token);

        self::assertResponseStatusCodeSame(403);
    }

    public function testUpdateNameAndEmail(): void
    {
        $responsable = $this->createResponsable();
        $token = $this->getToken($responsable->getEmail());
        $assistant = $this->createAssistant('assistant@test.com', 'clinique');
        // même clinique que le responsable
        $assistant->setClinic($responsable->getClinic());
        $this->em->flush();

        $data = $this->request('PUT', '/api/users/' . $assistant->getId(), [
            'name' => 'Nouveau Nom', 'email' => 'nouveau@test.com',
        ], $token);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('Nouveau Nom', $data['name']);
        self::assertSame('nouveau@test.com', $data['email']);
    }

    public function testUpdateRoleAsResponsable(): void
    {
        $responsable = $this->createResponsable();
        $token = $this->getToken($responsable->getEmail());
        $assistant = $this->createAssistant('assistant@test.com', 'clinique');
        $assistant->setClinic($responsable->getClinic());
        $this->em->flush();

        $data = $this->request('PUT', '/api/users/' . $assistant->getId(), ['role' => 'veterinaire'], $token);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('veterinaire', $data['role']);
        self::assertTrue($data['isVet']);
    }

    public function testUpdateRoleAsNonResponsableForbidden(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());
        $assistant = $this->createAssistant('assistant@test.com', 'clinique');
        $assistant->setClinic($vet->getClinic());
        $this->em->flush();

        $this->request('PUT', '/api/users/' . $assistant->getId(), ['role' => 'veterinaire'], $token);

        self::assertResponseStatusCodeSame(403);
    }

    public function testUpdateDifferentClinicForbidden(): void
    {
        $responsable = $this->createResponsable('responsable@test.com', 'clinique');
        $token = $this->getToken($responsable->getEmail());
        $otherVet = $this->createVet('other@test.com'); // autre clinique

        $this->request('PUT', '/api/users/' . $otherVet->getId(), ['name' => 'X'], $token);

        self::assertResponseStatusCodeSame(403);
    }

    public function testDeleteAsResponsable(): void
    {
        $responsable = $this->createResponsable();
        $token = $this->getToken($responsable->getEmail());
        $assistant = $this->createAssistant('assistant@test.com', 'clinique');
        $assistant->setClinic($responsable->getClinic());
        $this->em->flush();

        $this->request('DELETE', '/api/users/' . $assistant->getId(), [], $token);

        self::assertResponseStatusCodeSame(204);
    }
}
