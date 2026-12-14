Hello {{ $firstName }},

{{ $subject }}

@foreach ($bodyLines as $line)
{{ $line }}
@endforeach

@if (! empty($includeSignInButton))
Open CvSU ID Portal: {{ $signInUrl }}
@endif

---
Sent through the CvSU Student ID Portal by {{ $senderRoleLabel }}.
{{ $officeName }} | {{ $officeContact }}
