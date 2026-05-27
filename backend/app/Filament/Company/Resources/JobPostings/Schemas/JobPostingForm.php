<?php

namespace App\Filament\Company\Resources\JobPostings\Schemas;

use App\Enums\JobPostingStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class JobPostingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('location')
                            ->maxLength(255),
                        Select::make('employment_type')
                            ->options([
                                'full_time' => 'Full Time',
                                'part_time' => 'Part Time',
                                'contract' => 'Contract',
                                'internship' => 'Internship',
                                'remote' => 'Remote',
                            ])
                            ->default('full_time')
                            ->required(),
                        Select::make('category')
                            ->options([
                                'IT & Software' => 'IT & Software',
                                'Engineering' => 'Engineering',
                                'Healthcare' => 'Healthcare',
                                'Finance & Accounting' => 'Finance & Accounting',
                                'Marketing' => 'Marketing',
                                'Sales' => 'Sales',
                                'Administration' => 'Administration',
                                'Human Resources' => 'Human Resources',
                                'Design & Creative' => 'Design & Creative',
                                'Education' => 'Education',
                                'Legal' => 'Legal',
                                'Hospitality & Tourism' => 'Hospitality & Tourism',
                                'Construction' => 'Construction',
                                'Manufacturing' => 'Manufacturing',
                                'Logistics & Transport' => 'Logistics & Transport',
                                'Retail' => 'Retail',
                                'Customer Service' => 'Customer Service',
                                'Media & Communication' => 'Media & Communication',
                                'Other' => 'Other',
                            ])
                            ->searchable(),
                        TextInput::make('no_of_openings')
                            ->numeric()
                            ->minValue(1)
                            ->default(1)
                            ->label('No. of Openings'),
                    ]),

                Section::make('Job Requirements')
                    ->columns(2)
                    ->schema([
                        Select::make('job_level')
                            ->options([
                                'entry' => 'Entry Level',
                                'junior' => 'Junior Level',
                                'mid' => 'Mid Level',
                                'senior' => 'Senior Level',
                                'lead' => 'Lead / Manager',
                                'director' => 'Director',
                                'executive' => 'Executive / C-Level',
                            ])
                            ->label('Job Level'),
                        Select::make('education')
                            ->options([
                                'none' => 'No Requirement',
                                'gcse' => 'GCSE / O-Level',
                                'a_level' => 'A-Level',
                                'diploma' => 'Diploma / HND',
                                'bachelors' => 'Bachelor\'s Degree',
                                'masters' => 'Master\'s Degree',
                                'phd' => 'PhD / Doctorate',
                                'professional' => 'Professional Certification',
                            ]),
                        Select::make('experience')
                            ->options([
                                'fresher' => 'Fresher / No Experience',
                                '1_year' => '1 Year',
                                '2_years' => '2 Years',
                                '3_years' => '3 Years',
                                '5_years' => '5+ Years',
                                '10_years' => '10+ Years',
                            ]),
                        Select::make('desired_candidate')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                                'both' => 'Both (Male & Female)',
                                'other' => 'Any',
                            ])
                            ->default('both')
                            ->label('Desired Candidate'),
                        Select::make('work_shift')
                            ->options([
                                'day' => 'Day Shift',
                                'night' => 'Night Shift',
                                'rotating' => 'Rotating Shift',
                                'flexible' => 'Flexible',
                            ])
                            ->label('Work Shift'),
                        TagsInput::make('required_skills')
                            ->placeholder('Type a skill and press Enter')
                            ->columnSpanFull()
                            ->label('Required Skills'),
                    ]),

                Section::make('Salary & Description')
                    ->columns(2)
                    ->schema([
                        TextInput::make('salary_min')
                            ->numeric()
                            ->prefix('£')
                            ->label('Min Salary'),
                        TextInput::make('salary_max')
                            ->numeric()
                            ->prefix('£')
                            ->label('Max Salary'),
                        Textarea::make('description')
                            ->required()
                            ->rows(8)
                            ->columnSpanFull(),
                    ]),

                Section::make('Publishing')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->options([
                                JobPostingStatus::Draft->value => 'Draft',
                                JobPostingStatus::Published->value => 'Submit for Approval',
                                JobPostingStatus::Closed->value => 'Closed',
                            ])
                            ->helperText('Submitted jobs are reviewed by admin before going live.')
                            ->default(JobPostingStatus::Draft->value)
                            ->required()
                            ->live(),
                        DateTimePicker::make('expires_at')
                            ->label('Expiry Date'),
                    ]),
            ]);
    }
}
