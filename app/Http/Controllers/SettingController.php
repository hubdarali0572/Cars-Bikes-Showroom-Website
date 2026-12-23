<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        return Inertia::render('Settings/Index', [
            'settings' => Setting::allWithDefaults(),
            'logoUrl' => Setting::showroomDetails()['logo'],
        ]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $data = $request->validate([
            'showroom_name' => ['required', 'string', 'max:255'],
            'showroom_phone' => ['nullable', 'string', 'max:64'],
            'showroom_email' => ['nullable', 'email', 'max:255'],
            'showroom_address' => ['nullable', 'string', 'max:1000'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:10'],
            'timezone' => ['required', 'string', 'timezone'],
            'purchase_prefix' => ['required', 'string', 'max:12'],
            'sale_prefix' => ['required', 'string', 'max:12'],
            'booking_prefix' => ['required', 'string', 'max:12'],
            'payment_prefix' => ['required', 'string', 'max:12'],
            'expense_prefix' => ['required', 'string', 'max:12'],
            'job_prefix' => ['required', 'string', 'max:12'],
            'default_booking_expiry_days' => ['required', 'integer', 'min:1', 'max:90'],
            'invoice_terms' => ['nullable', 'string', 'max:5000'],
            'purchase_terms' => ['nullable', 'string', 'max:5000'],
            'sale_terms' => ['nullable', 'string', 'max:5000'],
            'booking_terms' => ['nullable', 'string', 'max:5000'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
        ]);

        foreach (array_keys(Setting::DEFAULTS) as $key) {
            if ($key === 'showroom_logo') {
                continue;
            }
            if (array_key_exists($key, $data)) {
                Setting::setValue($key, $data[$key] !== null ? (string) $data[$key] : '', 'showroom');
            }
        }

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');

            if (! $file->isValid()) {
                throw ValidationException::withMessages([
                    'logo' => 'Logo upload failed: ' . $file->getErrorMessage(),
                ]);
            }

            $sourcePath = $file->getRealPath() ?: $file->getPathname();
            if (! is_string($sourcePath) || $sourcePath === '' || ! is_readable($sourcePath)) {
                throw ValidationException::withMessages([
                    'logo' => 'Uploaded logo temporary file could not be read. Please check PHP upload_tmp_dir / upload size limits.',
                ]);
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png');
            $filename = 'showroom/logo-' . Str::random(16) . '.' . $extension;
            $contents = file_get_contents($sourcePath);

            if ($contents === false) {
                throw ValidationException::withMessages([
                    'logo' => 'Unable to read uploaded logo file contents.',
                ]);
            }

            Storage::disk('public')->put($filename, $contents);
            Setting::setValue('showroom_logo', 'storage/' . $filename, 'showroom', 'file');
        }

        return redirect()->route('settings.index')->with('success', 'Showroom settings updated successfully.');
    }
}
