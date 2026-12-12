<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Vehicle;
use App\Models\VehicleModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class VehicleOptionFilteringTest extends TestCase
{
    use RefreshDatabase;

    public function test_vehicle_create_edit_and_update_persist_details_and_media(): void
    {
        Storage::fake('public');
        $admin = $this->createSuperAdmin();
        $category = Category::create(['name' => 'Car', 'slug' => 'car', 'type' => 'cars']);
        $brand = Brand::create(['name' => 'Toyota', 'slug' => 'toyota', 'type' => 'car']);
        $model = VehicleModel::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'Corolla',
            'slug' => 'corolla',
        ]);
        $this->actingAs($admin);

        $this->post(route('vehicles.store'), [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'manufacture_date' => '2022-05-01',
            'condition' => 'used',
            'status' => 'available',
            'features' => json_encode(['Air conditioning', 'ABS']),
            'image' => UploadedFile::fake()->image('vehicle.png', 20, 20),
            'images' => [UploadedFile::fake()->image('gallery.png', 20, 20)],
            'inspection_pdf' => UploadedFile::fake()->create('inspection.pdf', 5, 'application/pdf'),
        ])
            ->assertRedirect(route('vehicles.index'))
            ->assertSessionHasNoErrors();

        $vehicle = Vehicle::where('title', 'Car Toyota Corolla')->firstOrFail();
        $this->assertSame(2022, $vehicle->year);
        $this->assertSame('0.00', $vehicle->price);
        $this->assertSame(['Air conditioning', 'ABS'], $vehicle->features);
        $this->assertSame(1, $vehicle->getMedia('images')->count());
        $this->assertSame(1, $vehicle->getMedia('gallery')->count());
        $this->assertSame(1, $vehicle->getMedia('inspection_pdf')->count());

        $image = $vehicle->getFirstMedia('images');
        $inspectionPdf = $vehicle->getFirstMedia('inspection_pdf');
        $imageUrl = $vehicle->image_url;
        $this->assertSame('public', $image->disk);
        $this->assertSame('public', $inspectionPdf->disk);
        $this->assertTrue(Storage::disk('public')->exists($image->getPathRelativeToRoot()));
        $this->assertTrue(Storage::disk('public')->exists($inspectionPdf->getPathRelativeToRoot()));
        $this->assertStringStartsWith(route('media.show', ['media' => $image->id]), $imageUrl);
        $this->assertSame(route('media.show', ['media' => $inspectionPdf->id]), $vehicle->inspection_pdf_url);

        $this->get(route('vehicles.edit', $vehicle->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vechicles/Edit')
                ->where('vehicle.title', 'Car Toyota Corolla')
                ->where('vehicle.image_url', $imageUrl)
                ->where('vehicle.inspection_pdf_url', route('media.show', ['media' => $inspectionPdf->id]))
                ->where('vehicle.gallery.0', route('media.show', ['media' => $vehicle->getFirstMedia('gallery')->id]))
            );

        $this->get(route('media.show', ['media' => $inspectionPdf->id]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->get(route('media.show', ['media' => $image->id]))->assertOk();

        $vehicle->price = 1800000;
        $vehicle->save();

        $this->post(route('vehicles.update', $vehicle->id), [
            '_method' => 'put',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'manufacture_date' => '2023-06-01',
            'condition' => 'used',
            'status' => 'available',
            'features' => json_encode(['Air conditioning', 'ABS']),
            'remove_inspection_pdf' => '1',
            'remove_images' => '1',
            'image' => UploadedFile::fake()->image('updated-vehicle.png', 20, 20),
            'images' => [UploadedFile::fake()->image('updated-gallery.png', 20, 20)],
        ])
            ->assertRedirect(route('vehicles.index'))
            ->assertSessionHasNoErrors();

        $vehicle->refresh();
        $this->assertSame('Car Toyota Corolla', $vehicle->title);
        $this->assertSame('1800000.00', $vehicle->price);
        $this->assertSame(1, $vehicle->getMedia('images')->count());
        $this->assertSame(1, $vehicle->getMedia('gallery')->count());
        $this->assertCount(0, $vehicle->getMedia('inspection_pdf'));
        $this->assertSame(1, Media::where('model_type', Vehicle::class)
            ->where('model_id', $vehicle->id)
            ->where('collection_name', 'images')
            ->count());
    }

    public function test_create_form_receives_only_active_vehicle_options(): void
    {
        $admin = $this->createSuperAdmin();
        $bike = Category::create([
            'name' => 'Bike',
            'slug' => 'bike',
            'type' => 'bikes',
        ]);
        $car = Category::create([
            'name' => 'Car',
            'slug' => 'car',
            'type' => 'cars',
        ]);
        Category::create([
            'name' => 'Inactive Bike',
            'slug' => 'inactive-bike',
            'type' => 'bikes',
            'status_checking' => 'inactive',
        ]);

        $honda = Brand::create(['name' => 'Honda', 'slug' => 'honda', 'type' => 'bike']);
        Brand::create([
            'name' => 'Inactive Honda',
            'slug' => 'inactive-honda',
            'type' => 'bike',
            'status_checking' => 'inactive',
        ]);
        $bikeModel = VehicleModel::create([
            'brand_id' => $honda->id,
            'category_id' => $bike->id,
            'name' => 'CD 70',
            'slug' => 'cd-70',
        ]);
        VehicleModel::create([
            'brand_id' => $honda->id,
            'category_id' => $bike->id,
            'name' => 'Inactive model',
            'slug' => 'inactive-model',
            'status_checking' => 'inactive',
        ]);

        $this->actingAs($admin)
            ->get(route('vehicles.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Vechicles/Create')
                ->where('categories', fn ($categories) => collect($categories)->pluck('id')->all() === [
                    $bike->id,
                    $car->id,
                ])
                ->where('brands', fn ($brands) => collect($brands)->pluck('id')->all() === [$honda->id])
                ->where('models', fn ($models) => collect($models)->pluck('id')->all() === [$bikeModel->id])
            );
    }

    public function test_vehicle_submission_rejects_a_brand_of_another_vehicle_type(): void
    {
        $admin = $this->createSuperAdmin();
        $bike = Category::create(['name' => 'Bike', 'slug' => 'bike', 'type' => 'bikes']);
        $carBrand = Brand::create(['name' => 'Toyota', 'slug' => 'toyota', 'type' => 'car']);
        $model = VehicleModel::create([
            'brand_id' => $carBrand->id,
            'category_id' => $bike->id,
            'name' => 'Cross-category model',
            'slug' => 'cross-category-model',
        ]);

        $this->actingAs($admin)
            ->post(route('vehicles.store'), [
                'category_id' => $bike->id,
                'brand_id' => $carBrand->id,
                'model_id' => $model->id,
            ])
            ->assertSessionHasErrors('brand_id');
    }

    public function test_vehicle_submission_rejects_a_model_from_another_category(): void
    {
        $admin = $this->createSuperAdmin();
        $bike = Category::create(['name' => 'Bike', 'slug' => 'bike', 'type' => 'bikes']);
        $car = Category::create(['name' => 'Car', 'slug' => 'car', 'type' => 'cars']);
        $honda = Brand::create(['name' => 'Honda', 'slug' => 'honda', 'type' => 'bike']);
        $model = VehicleModel::create([
            'brand_id' => $honda->id,
            'category_id' => $car->id,
            'name' => 'Car model',
            'slug' => 'car-model',
        ]);

        $this->actingAs($admin)
            ->post(route('vehicles.store'), [
                'category_id' => $bike->id,
                'brand_id' => $honda->id,
                'model_id' => $model->id,
            ])
            ->assertSessionHasErrors('model_id');
    }
}
