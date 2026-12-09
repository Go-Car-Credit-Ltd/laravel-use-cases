<?php

declare(strict_types=1);

namespace Ylsalame\LaravelUseCases\Tests\Feature;

use Ylsalame\LaravelUseCases\Tests\Fixtures\UseCases\NoResourceUseCase;
use Ylsalame\LaravelUseCases\Tests\TestCase;

/**
 * What an endpoint does with each kind of UseCase declaration and result.
 */
class EndpointWiringTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // With debug on, the package handler puts the exception message in errorData.msg.
        $app['config']->set('app.debug', true);
    }

    public function test_a_use_case_without_a_resource_is_refused_before_it_executes(): void
    {
        $response = $this->getJson('/without-resource?name=John');

        $response->assertStatus(500);
        $message = $response->json('errorData.msg');
        $this->assertIsString($message);
        $this->assertStringContainsString('declares no RESOURCE', $message);
        $this->assertFalse(NoResourceUseCase::$executed, 'execute() must not run when the endpoint cannot answer');
    }

    public function test_an_internal_use_case_cannot_be_reached_from_an_endpoint(): void
    {
        $response = $this->getJson('/internal');

        $response->assertStatus(500);
        $message = $response->json('errorData.msg');
        $this->assertIsString($message);
        $this->assertStringContainsString('internal-only', $message);
    }

    public function test_a_list_result_becomes_one_resource_per_entry(): void
    {
        $response = $this->getJson('/list');

        $response->assertStatus(200);
        $response->assertExactJson([['item' => 'a'], ['item' => 'b']]);
    }

    public function test_resource_as_single_puts_the_whole_list_in_one_resource(): void
    {
        $response = $this->getJson('/list-as-single');

        $response->assertStatus(200);
        $response->assertExactJson(['item' => ['a', 'b']]);
    }

    public function test_a_paginator_keeps_its_page_data_and_shapes_each_item(): void
    {
        $response = $this->getJson('/paginated');

        $response->assertStatus(200);
        $response->assertJsonPath('data', [['item' => 'a'], ['item' => 'b']]);
        $response->assertJsonPath('total', 2);
        $response->assertJsonPath('current_page', 1);
    }

    public function test_an_exception_in_the_use_case_returns_the_package_error_response(): void
    {
        $response = $this->getJson('/failing');

        $response->assertStatus(500);
        $response->assertJsonPath('status', 'failure');
        $response->assertJsonPath('message', 'An unexpected error has happened');
        $response->assertJsonPath('errorData.msg', 'the use case failed');
    }
}
