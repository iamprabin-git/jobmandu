<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Company Logo --}}
        <x-filament::section heading="Company Logo" icon="heroicon-o-photo" description="Upload or update your company logo. This will be displayed on your job listings and company profile.">
            <form wire:submit="saveLogo">
                {{ $this->logoForm }}
                <div class="mt-4">
                    <x-filament::button type="submit">
                        Update Logo
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Company Contact Details --}}
        <x-filament::section heading="Company Contact Details" icon="heroicon-o-building-office-2" description="Company name, email, and phone number displayed to job seekers.">
            <form wire:submit="saveCompanyContact">
                {{ $this->companyContactForm }}
                <div class="mt-4">
                    <x-filament::button type="submit">
                        Save Company Contact
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Contact Person --}}
        <x-filament::section heading="Contact Person" icon="heroicon-o-user" description="Your personal details as the company representative. Email cannot be changed.">
            <form wire:submit="savePerson">
                {{ $this->personForm }}
                <div class="mt-4">
                    <x-filament::button type="submit">
                        Save Contact Person
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Change Password --}}
        <x-filament::section heading="Change Password" icon="heroicon-o-key" description="Set a new password for your account. No need to enter your current password.">
            <form wire:submit="savePassword">
                {{ $this->passwordForm }}
                <div class="mt-4">
                    <x-filament::button type="submit" color="warning">
                        Update Password
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

    </div>
</x-filament-panels::page>
