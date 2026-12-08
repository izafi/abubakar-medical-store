{{-- =========================================================================
     MEDICINE DETAILS MODAL (Unified Reference Popup)
     ========================================================================= --}}
@include('partials.medicine-details-popup', [
    'medVar' => 'selectedMedicine',
    'closeFn' => 'closeDetailsModal()',
    'editMode' => 'modal',
])
