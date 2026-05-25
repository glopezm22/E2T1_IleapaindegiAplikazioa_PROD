<?php

use App\Models\Group;
use App\Models\PortfolioEntry;
use App\Models\Student;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('portfolio requiere autenticación', function () {
    $response = $this->getJson('/api/portfolio');
    $response->assertStatus(401);
});

test('usuario autenticado puede listar el portfolio', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->getJson('/api/portfolio');
    $response->assertStatus(200)->assertJsonIsArray();
});

test('usuario autenticado puede crear una entrada de portfolio', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $group   = Group::create(['name' => 'TestPortfolio']);
    $student = Student::create([
        'name'     => 'Ana',
        'surnames' => 'García',
        'group_id' => $group->id,
        'user_id'  => $user->id,
    ]);

    $response = $this->postJson('/api/portfolio', [
        'student_id' => $student->id,
        'type'       => 'corte',
        'title'      => 'Primer corte Bob',
    ]);

    $response->assertStatus(201)
             ->assertJsonFragment(['type' => 'corte'])
             ->assertJsonFragment(['title' => 'Primer corte Bob']);
});

test('no se puede crear una entrada sin student_id', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/portfolio', [
        'type'  => 'color',
        'title' => 'Tinte',
    ]);

    $response->assertStatus(422)
             ->assertJsonValidationErrors(['student_id']);
});

test('no se puede crear una entrada con tipo inválido', function () {
    $user    = User::factory()->create();
    $group   = Group::create(['name' => 'TestPortfolio2']);
    $student = Student::create([
        'name' => 'Test', 'surnames' => 'Student',
        'group_id' => $group->id, 'user_id' => $user->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/portfolio', [
        'student_id' => $student->id,
        'type'       => 'tipo_inexistente',
    ]);

    $response->assertStatus(422)
             ->assertJsonValidationErrors(['type']);
});

test('usuario autenticado puede ver una entrada de portfolio', function () {
    $user  = User::factory()->create();
    Sanctum::actingAs($user);

    $group   = Group::create(['name' => 'TestPortfolio3']);
    $student = Student::create([
        'name' => 'Carlos', 'surnames' => 'López',
        'group_id' => $group->id, 'user_id' => $user->id,
    ]);

    $entry = PortfolioEntry::create([
        'student_id' => $student->id,
        'type'       => 'mecha',
        'title'      => 'Mechas balayage',
    ]);

    $response = $this->getJson("/api/portfolio/{$entry->id}");
    $response->assertStatus(200)
             ->assertJsonFragment(['id' => $entry->id]);
});

test('usuario autenticado puede eliminar una entrada de portfolio', function () {
    $user  = User::factory()->create();
    Sanctum::actingAs($user);

    $group   = Group::create(['name' => 'TestPortfolio4']);
    $student = Student::create([
        'name' => 'María', 'surnames' => 'Fernández',
        'group_id' => $group->id, 'user_id' => $user->id,
    ]);

    $entry = PortfolioEntry::create([
        'student_id' => $student->id,
        'type'       => 'tratamiento',
    ]);

    $response = $this->deleteJson("/api/portfolio/{$entry->id}");
    $response->assertStatus(204);

    $this->assertDatabaseMissing('portfolio_entries', ['id' => $entry->id]);
});

test('se puede filtrar el portfolio por estudiante', function () {
    $user  = User::factory()->create();
    Sanctum::actingAs($user);

    $group    = Group::create(['name' => 'TestPortfolio5']);
    $student1 = Student::create([
        'name' => 'Laura', 'surnames' => 'M',
        'group_id' => $group->id, 'user_id' => $user->id,
    ]);
    $student2 = Student::create([
        'name' => 'Pedro', 'surnames' => 'G',
        'group_id' => $group->id, 'user_id' => $user->id,
    ]);

    PortfolioEntry::create(['student_id' => $student1->id, 'type' => 'corte']);
    PortfolioEntry::create(['student_id' => $student2->id, 'type' => 'color']);

    $response = $this->getJson("/api/portfolio?student_id={$student1->id}");
    $response->assertStatus(200)
             ->assertJsonCount(1)
             ->assertJsonFragment(['student_id' => $student1->id]);
});

test('se puede filtrar el portfolio por tipo', function () {
    $user  = User::factory()->create();
    Sanctum::actingAs($user);

    $group   = Group::create(['name' => 'TestPortfolio6']);
    $student = Student::create([
        'name' => 'Eva', 'surnames' => 'R',
        'group_id' => $group->id, 'user_id' => $user->id,
    ]);

    PortfolioEntry::create(['student_id' => $student->id, 'type' => 'corte']);
    PortfolioEntry::create(['student_id' => $student->id, 'type' => 'color']);
    PortfolioEntry::create(['student_id' => $student->id, 'type' => 'mecha']);

    $response = $this->getJson("/api/portfolio?type=color");
    $response->assertStatus(200)
             ->assertJsonCount(1)
             ->assertJsonFragment(['type' => 'color']);
});
