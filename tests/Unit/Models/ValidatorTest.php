<?php

/**
 * Basic happy-flow unit tests for the MemberData Validator model.
 *
 * The Validator is a pure PHP class with no WordPress runtime
 * dependencies, so these tests run without a WordPress installation.
 *
 * Suggestions for the team Tester to extend these tests:
 * - cover the remaining rules: date, datetime, in/not-in, email, url,
 *   gte/gt/lte/lt comparisons and their date/money variants
 * - cover `expandRule`/`validateField` edge cases (array rules with
 *   label/message, pipe-separated strings, parameters with "=")
 * - once a WordPress test harness is available, move integration-style
 *   tests (e.g. Member model persistence) here.
 */

namespace MemberData\Tests\Unit\Models;

use MemberData\Models\Validator;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
    private function model(array $rules, array $values): object
    {
        $model = new \stdClass();
        $model->rules = $rules;
        foreach ($values as $field => $value) {
            $model->{$field} = $value;
        }
        return $model;
    }

    public function testValidateAcceptsARequiredStringValue(): void
    {
        $validator = new Validator($this->model(
            ['name' => ['rules' => 'required']],
            ['name' => 'John Doe']
        ));

        $this->assertTrue($validator->validate());
        $this->assertSame([], $validator->errors);
    }

    public function testValidateRejectsAMissingRequiredField(): void
    {
        // a null value fails the required rule; an empty string is
        // deliberately not treated as missing by valueFailsRequired()
        $validator = new Validator($this->model(
            ['name' => ['rules' => 'required', 'label' => 'Name']],
            ['name' => null]
        ));

        $this->assertFalse($validator->validate());
        $this->assertNotEmpty($validator->errors);
    }

    public function testValidateWithSkipRuleOnlyIsAlwaysValid(): void
    {
        $validator = new Validator($this->model(
            ['anything' => ['rules' => 'skip']],
            ['anything' => null]
        ));

        $this->assertTrue($validator->validate());
    }

    public function testValidateSkipRuleDoesNotShortCircuitOtherRules(): void
    {
        // unlike the front-end, the PHP validator keeps validating rules
        // after a skip rule: a skip followed by required still fails
        $validator = new Validator($this->model(
            ['anything' => ['rules' => 'skip|required']],
            ['anything' => null]
        ));

        $this->assertFalse($validator->validate());
    }

    public function testValidateIntegerValue(): void
    {
        $validator = new Validator($this->model(
            ['age' => ['rules' => 'int']],
            ['age' => '42']
        ));

        $this->assertTrue($validator->validate());
        // the int rule coerces its local copy of the value; the model
        // property itself is left untouched
        $this->assertSame('42', $validator->model->age);
    }

    public function testValidateCollectsErrorsForMultipleFailingFields(): void
    {
        $validator = new Validator($this->model(
            [
                'first' => ['rules' => 'required', 'label' => 'First'],
                'second' => ['rules' => 'required', 'label' => 'Second'],
            ],
            ['first' => null, 'second' => null]
        ));

        $this->assertFalse($validator->validate());
        $this->assertGreaterThanOrEqual(2, sizeof($validator->errors));
    }
}
