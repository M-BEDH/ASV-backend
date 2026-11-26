<?php

namespace App\Tests\Controller;

final class OwnerControllerTest extends ApiTestCase
{
    public function testList(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $data = $this->request('GET', '/api/owners', [], $token);

        self::assertResponseStatusCodeSame(200);
    }

    public function testCreate(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $data = $this->request('POST', '/api/owners', [
            'nom'    => 'Dupont',
            'prenom' => 'Jean',
            'email'  => 'dupont@test.com',
        ], $token);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('Dupont', $data['nom']);
        self::assertSame('Jean', $data['prenom']);
    }

    public function testCreateMissingFields(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $this->request('POST', '/api/owners', ['nom' => 'Dupont'], $token);

        self::assertResponseStatusCodeSame(400);
    }

    // Nouveau parcours : créer le propriétaire et son 1er animal en un seul appel (clinique uniquement)
    public function testCreateWithAnimal(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $data = $this->request('POST', '/api/owners', [
            'nom'    => 'Dupont',
            'prenom' => 'Jean',
            'email'  => 'dupont@test.com',
            'animal' => ['nom' => 'Rex', 'espece' => 'Chien'],
        ], $token);

        self::assertResponseStatusCodeSame(201);
        self::assertSame('Rex', $data['animal']['nom']);
        self::assertSame('Chien', $data['animal']['espece']);
        self::assertSame($data['id'], $data['animal']['proprietaire']['id']);
    }

    // Le bloc animal imbriqué suit les mêmes règles de validation que la création d'animal directe
    public function testCreateWithAnimalMissingFields(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $this->request('POST', '/api/owners', [
            'nom'    => 'Dupont',
            'prenom' => 'Jean',
            'email'  => 'dupont@test.com',
            'animal' => ['nom' => 'Rex'],
        ], $token);

        self::assertResponseStatusCodeSame(400);
    }

    // Un email déjà présent dans le même établissement ne bloque plus : le nouvel animal est rattaché
    // au propriétaire déjà existant, plutôt que de renvoyer une erreur de doublon.
    public function testCreateWithExistingEmailInSameClinicAttachesAnimal(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $first = $this->request('POST', '/api/owners', [
            'nom' => 'Dupont', 'prenom' => 'Jean', 'email' => 'dupont@test.com',
        ], $token);
        self::assertResponseStatusCodeSame(201);

        $second = $this->request('POST', '/api/owners', [
            'nom' => 'Dupont', 'prenom' => 'Jean', 'email' => 'dupont@test.com',
            'animal' => ['nom' => 'Milo', 'espece' => 'Chat'],
        ], $token);

        self::assertResponseStatusCodeSame(200);
        self::assertSame($first['id'], $second['id'], 'Même propriétaire réutilisé, pas de doublon créé');
        self::assertSame('Milo', $second['animal']['nom']);
    }

    // En refuge/association, l'Owner n'est jamais rattaché à la structure : le bloc animal imbriqué
    // est donc ignoré (pas d'erreur), cohérent avec la règle "pas d'Owner en contexte refuge".
    public function testCreateWithAnimalIgnoredInRefuge(): void
    {
        $vet = $this->createVet('vet-refuge@test.com', 'refuge');
        $token = $this->getToken($vet->getEmail());

        $data = $this->request('POST', '/api/owners', [
            'nom' => 'Dupont', 'prenom' => 'Jean', 'email' => 'dupont@test.com',
            'animal' => ['nom' => 'Rex', 'espece' => 'Chien'],
        ], $token);

        self::assertResponseStatusCodeSame(201);
        self::assertArrayNotHasKey('animal', $data);
        self::assertSame([], $data['clinicIds']);
    }

    public function testUpdate(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $created = $this->request('POST', '/api/owners', ['nom' => 'Dupont', 'prenom' => 'Jean', 'email' => 'dupont@test.com'], $token);
        $updated = $this->request('PUT', '/api/owners/' . $created['id'], ['nom' => 'Martin'], $token);

        self::assertResponseStatusCodeSame(200);
        self::assertSame('Martin', $updated['nom']);
    }

    public function testDelete(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $created = $this->request('POST', '/api/owners', ['nom' => 'Dupont', 'prenom' => 'Jean', 'email' => 'dupont@test.com'], $token);
        $this->request('DELETE', '/api/owners/' . $created['id'], [], $token);

        self::assertResponseStatusCodeSame(204);
    }

    public function testDeleteNotFound(): void
    {
        $vet = $this->createVet();
        $token = $this->getToken($vet->getEmail());

        $this->request('DELETE', '/api/owners/inexistant-id', [], $token);

        self::assertResponseStatusCodeSame(404);
    }
}
