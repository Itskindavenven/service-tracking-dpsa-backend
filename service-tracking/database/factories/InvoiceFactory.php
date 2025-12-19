<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Invoice::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'project_id' => Project::factory(), // Automatically create a project
            'finance_id' => User::factory(), // Automatically create a user
            'invoice_number' => 'INV-' . $this->faker->unique()->numerify('#####'),
            'termin' => $this->faker->randomElement(['DP', 'Pelunasan']),
            'amount' => $this->faker->numberBetween(1000000, 50000000),
            'due_date' => $this->faker->dateTimeBetween('now', '+1 month'),
            'status' => 'unpaid',
            'payment_proof_path' => null,
            'paid_at' => null,
        ];
    }
}
