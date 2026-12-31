<?php

namespace App\Models\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasProfilePhoto
{
    public function updateProfilePhoto(UploadedFile $photo): void
    {
        $this->replaceProfilePhoto($photo->storePublicly('profile-photos', ['disk' => config('app.profile_photo_disk', 'public')]));
    }

    public function deleteProfilePhoto(): void
    {
        $this->replaceProfilePhoto(null);
    }

    /**
     * Get the address of the photo, or of a picture with the user's initials.
     *
     * @return Attribute<string, never>
     */
    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->profile_photo_path
            ? $this->profilePhotoDisk()->url($this->profile_photo_path)
            : $this->initialsUrl());
    }

    protected function replaceProfilePhoto(?string $path): void
    {
        $previous = $this->profile_photo_path;

        $this->forceFill(['profile_photo_path' => $path])->save();

        if ($previous) {
            $this->profilePhotoDisk()->delete($previous);
        }
    }

    protected function initialsUrl(): string
    {
        $initials = collect(explode(' ', $this->name))->map(fn (string $name) => mb_substr($name, 0, 1))->join(' ');

        return 'https://ui-avatars.com/api/?name='.urlencode(trim($initials)).'&color=7F9CF5&background=EBF4FF';
    }

    protected function profilePhotoDisk(): Filesystem
    {
        return Storage::disk(config('app.profile_photo_disk', 'public'));
    }
}
