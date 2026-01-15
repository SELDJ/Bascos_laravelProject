<x-layouts.app :title="__('Trash')">
    <div class="space-y-8">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-100">
                {{ session('status') }}
            </div>
        @endif

        <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
            <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Trash</h2>
                    <p class="text-sm text-zinc-500">Restore or permanently delete employees.</p>
                </div>
                <span class="text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ $employees->total() }} records</span>
            </div>

            <!-- Search and Filter Section -->
            <form method="GET" action="{{ route('trash.index') }}" class="mb-4 flex flex-col gap-3 md:flex-row md:items-end">
                <div class="flex-1">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-100">Search</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search ?? '' }}"
                        placeholder="Search by name, email, or job title..."
                        class="mt-1 w-full rounded-xl border border-zinc-200 px-3 py-2 text-sm text-zinc-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                    />
                </div>
                <div class="md:w-48">
                    <label class="text-sm font-medium text-zinc-700 dark:text-zinc-100">Department</label>
                    <select
                        name="department_id"
                        class="mt-1 w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-900 shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                    >
                        <option value="">All Departments</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected(($selectedDepartment ?? '') == $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <button
                        type="submit"
                        class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        Filter
                    </button>
                    @if(request('search') || request('department_id'))
                        <a
                            href="{{ route('trash.index') }}"
                            class="inline-flex items-center rounded-xl border border-zinc-300 bg-white px-4 py-2 text-sm font-semibold text-zinc-700 shadow hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700"
                        >
                            Clear
                        </a>
                    @endif
                </div>
            </form>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                    <thead class="bg-zinc-50 text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-800 dark:text-zinc-300">
                        <tr>
                            <th class="px-4 py-3 text-left">Avatar</th>
                            <th class="px-4 py-3 text-left">Employee</th>
                            <th class="px-4 py-3 text-left">Department</th>
                            <th class="px-4 py-3 text-left">Email</th>
                            <th class="px-4 py-3 text-left">Deleted At</th>
                            <th class="px-4 py-3 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($employees as $employee)
                            <tr class="align-top">
                                <td class="px-4 py-4">
                                    @if($employee->photo)
                                        <img src="{{ asset('storage/' . $employee->photo) }}" alt="{{ $employee->full_name }}" class="h-10 w-10 rounded-full object-cover">
                                    @else
                                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white">
                                            {{ $employee->initials }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-zinc-900 dark:text-white">{{ $employee->full_name }}</div>
                                    <div class="text-xs text-zinc-500">{{ $employee->employee_code }} · {{ $employee->job_title }}</div>
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-100">
                                    {{ $employee->department->name ?? 'N/A' }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-100">
                                    {{ $employee->email }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-100">
                                    {{ $employee->deleted_at->format('M d, Y H:i') }}
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex flex-wrap gap-2">
                                        <form
                                            method="POST"
                                            action="{{ route('trash.restore', $employee->id) }}"
                                            onsubmit="return confirm('Restore {{ $employee->full_name }}?');"
                                        >
                                            @csrf
                                            <flux:button size="sm" variant="filled" type="submit">
                                                Restore
                                            </flux:button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('trash.force-delete', $employee->id) }}"
                                            onsubmit="return confirm('Permanently delete {{ $employee->full_name }}? This action cannot be undone.');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <flux:button size="sm" variant="danger" type="submit">
                                                Delete Forever
                                            </flux:button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-sm text-zinc-500 dark:text-zinc-300">
                                    Trash is empty. No deleted employees found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $employees->links() }}
            </div>
        </div>
    </div>
</x-layouts.app>
