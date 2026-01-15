<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Employees Export</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }
        .info {
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f5f5f5;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #4f46e5;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }
    </style>
</head>
<body>
    <h1>Employee Directory</h1>
    
    @if($search || $department)
        <div class="info">
            <strong>Filters Applied:</strong><br>
            @if($search)
                Search: {{ $search }}<br>
            @endif
            @if($department)
                Department: {{ $department }}<br>
            @endif
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th>Employee Code</th>
                <th>Name</th>
                <th>Email</th>
                <th>Job Title</th>
                <th>Department</th>
                <th>Employment Type</th>
                <th>Hire Date</th>
                <th>Salary</th>
            </tr>
        </thead>
        <tbody>
            @forelse($employees as $employee)
                <tr>
                    <td>{{ $employee->employee_code }}</td>
                    <td>{{ $employee->full_name }}</td>
                    <td>{{ $employee->email }}</td>
                    <td>{{ $employee->job_title }}</td>
                    <td>{{ $employee->department->name ?? 'N/A' }}</td>
                    <td>{{ $employee->employment_type }}</td>
                    <td>{{ optional($employee->hire_date)->format('M d, Y') ?? '—' }}</td>
                    <td>{{ $employee->salary ? '₱' . number_format($employee->salary, 2) : '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center;">No employees found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Generated on {{ now()->format('F d, Y \a\t h:i A') }}<br>
        Total Records: {{ $employees->count() }}
    </div>
</body>
</html>
