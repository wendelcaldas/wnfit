<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Organizacao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StudentProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_list_shows_enrollment_and_financial_status_independently(): void
    {
        [$user, $organization] = $this->organizationWithUser();
        $active = Aluno::query()->create([
            'organizacao_id' => $organization->id,
            'nome' => 'Aluno ativo',
            'status' => 'ativo',
        ]);
        $active->cobrancas()->create([
            'organizacao_id' => $organization->id,
            'competencia' => today()->subDay()->format('Y-m'),
            'vencimento' => today()->subDay(),
            'valor' => 100,
            'status' => 'pendente',
        ]);
        Aluno::query()->create([
            'organizacao_id' => $organization->id,
            'nome' => 'Aluno pausado',
            'status' => 'pausado',
            'vencimento' => today()->addDays(3),
        ]);
        Aluno::query()->create([
            'organizacao_id' => $organization->id,
            'nome' => 'Aluno em avaliação',
            'status' => 'avaliacao',
        ]);

        $this->actingAs($user)->getJson('/api/students?status=ativo')->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.status', 'Ativo')
            ->assertJsonPath('students.0.financialStatus', 'Inadimplente');
        $this->getJson('/api/students?status=pausado')->assertOk()
            ->assertJsonPath('students.0.status', 'Pausado')
            ->assertJsonPath('students.0.financialStatus', 'Vence em breve');
        $this->getJson('/api/students?status=avaliacao')->assertOk()
            ->assertJsonPath('students.0.status', 'Em avaliação')
            ->assertJsonPath('students.0.financialStatus', 'Sem informação');
    }

    public function test_profile_and_health_can_be_completed_after_registration(): void
    {
        [$user, $organization] = $this->organizationWithUser();
        $student = Aluno::query()->create([
            'organizacao_id' => $organization->id,
            'nome' => 'Aluno Rapido',
            'telefone' => '(71) 99999-0000',
            'plano' => 'Plano Mensal',
            'status' => 'ativo',
        ]);

        $response = $this->actingAs($user)->patchJson("/api/students/{$student->id}", [
            'email' => 'aluno@example.com',
            'data_nascimento' => '1995-05-20',
            'contato_emergencia' => 'Maria',
            'telefone_emergencia' => '(71) 98888-0000',
            'objetivo' => 'Ganho de massa',
            'peso' => 78.5,
            'altura' => 180,
            'restricoes_medicas' => 'Nenhuma restricao conhecida',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('student.profile.emergencyContact', 'Maria')
            ->assertJsonPath('student.health.goal', 'Ganho de massa');

        $this->assertGreaterThan(50, $response->json('student.profileCompletion'));
        $this->assertDatabaseHas('alunos', [
            'id' => $student->id,
            'contato_emergencia' => 'Maria',
            'restricoes_medicas' => 'Nenhuma restricao conhecida',
        ]);
    }

    public function test_student_from_another_organization_cannot_be_updated(): void
    {
        [$user] = $this->organizationWithUser('academia-a');
        [, $otherOrganization] = $this->organizationWithUser('academia-b');
        $student = Aluno::query()->create([
            'organizacao_id' => $otherOrganization->id,
            'nome' => 'Aluno Externo',
            'telefone' => '(71) 90000-0000',
            'plano' => 'Plano Mensal',
            'status' => 'ativo',
        ]);

        $this->actingAs($user)->patchJson("/api/students/{$student->id}", ['nome' => 'Nome Alterado'])
            ->assertNotFound();
    }

    public function test_student_photo_is_saved_replaced_and_protected_by_organization(): void
    {
        Storage::fake('local');
        [$user, $organization] = $this->organizationWithUser();
        [$otherUser] = $this->organizationWithUser('outra');
        $student = Aluno::query()->create(['organizacao_id' => $organization->id, 'nome' => 'Aluno', 'telefone' => '71999990000', 'plano' => 'Mensal', 'status' => 'ativo', 'data_nascimento' => '2000-10-07']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-06 12:00:00'));
        $this->actingAs($user)->getJson('/api/students/'.$student->id)->assertOk()->assertJsonPath('student.age', 25)->assertJsonPath('student.photoUrl', null);
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aSUQAAAAASUVORK5CYII=');
        $this->postJson('/api/students/'.$student->id.'/photo', ['photo' => UploadedFile::fake()->createWithContent('foto.png', $image)])->assertOk()->assertJsonStructure(['photoUrl']);
        $first = $student->fresh()->foto_path;
        Storage::disk('local')->assertExists($first);
        $this->get('/api/students/'.$student->id.'/photo')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->postJson('/api/students/'.$student->id.'/photo', ['photo' => UploadedFile::fake()->createWithContent('nova.png', $image)])->assertOk();
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($student->fresh()->foto_path);
        $this->postJson('/api/students/'.$student->id.'/photo', ['photo' => UploadedFile::fake()->create('texto.txt', 1, 'text/plain')])->assertUnprocessable()->assertJsonValidationErrors('photo');
        $this->actingAs($otherUser)->get('/api/students/'.$student->id.'/photo')->assertNotFound();
        $this->postJson('/api/students/'.$student->id.'/photo', ['photo' => UploadedFile::fake()->createWithContent('foto.png', $image)])->assertNotFound();
    }

    public function test_photo_uploaded_by_student_is_a_small_square_for_teacher_and_remains_private(): void
    {
        Storage::fake('local');
        [$teacher, $organization] = $this->organizationWithUser();
        [$otherTeacher] = $this->organizationWithUser('other-photo');
        $student = Aluno::create(['organizacao_id' => $organization->id, 'nome' => 'Aluno com foto', 'status' => 'ativo']);
        $account = \App\Models\StudentAccount::create(['aluno_id' => $student->id, 'username' => 'photo-test', 'password' => 'PhotoTest123!', 'must_change_password' => false, 'credential_version' => 1]);
        $this->actingAs($account, 'student')->withSession(['student_credential_version' => 1])
            ->postJson('/api/student/photo', ['photo' => UploadedFile::fake()->image('retangular.jpg', 1600, 900)])->assertOk();
        $original = $student->fresh()->foto_path;
        $this->actingAs($teacher, 'web');
        $response = $this->get('/api/students/'.$student->id.'/photo')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $thumbnail = app(\App\Services\StudentPhotoService::class)->thumbnailPath($original);
        $bytes = Storage::disk('local')->get($thumbnail);
        $dimensions = getimagesizefromstring($bytes);
        $this->assertSame(256, $dimensions[0]);
        $this->assertSame(256, $dimensions[1]);
        $this->assertLessThan(100 * 1024, strlen($bytes));
        $etag = $response->headers->get('ETag');
        $this->get('/api/students/'.$student->id.'/photo', ['If-None-Match' => $etag])->assertStatus(304);
        $this->actingAs($otherTeacher)->get('/api/students/'.$student->id.'/photo', ['If-None-Match' => $etag])->assertNotFound();
        $this->actingAs($teacher)->postJson('/api/students/'.$student->id.'/photo', ['photo' => UploadedFile::fake()->image('vertical.png', 900, 1600)])->assertOk();
        Storage::disk('local')->assertMissing($thumbnail);
        Storage::disk('local')->assertMissing($original);
        $this->get('/api/students/'.$student->id.'/photo')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    private function organizationWithUser(string $slug = 'academia-teste'): array
    {
        $user = User::factory()->create();
        $organization = Organizacao::query()->create([
            'nome_fantasia' => $slug,
            'slug' => $slug,
            'tipo' => 'academia',
            'ativa' => true,
        ]);
        $organization->usuarios()->attach($user->id, ['papel' => 'proprietario', 'status' => 'ativo']);

        return [$user, $organization];
    }
}
