{{--
    Accordion-style sidebar: collapse every navigation group except the one holding the active page.
    Runs on first load and after every SPA navigation; users can still open other groups manually
    until they navigate again. Uses Filament's own Alpine sidebar store (collapsedGroups).
--}}
<script>
    (() => {
        const syncSidebarGroups = () => {
            const store = window.Alpine?.store?.('sidebar');

            if (!store) {
                return;
            }

            const groups = [...document.querySelectorAll('.fi-main-sidebar .fi-sidebar-group.fi-collapsible[data-group-label]')];

            if (groups.length === 0) {
                return;
            }

            const active = groups.find((group) => group.classList.contains('fi-active'));

            store.collapsedGroups = groups
                .map((group) => group.dataset.groupLabel)
                .filter((label) => label !== active?.dataset.groupLabel);
        };

        document.addEventListener('livewire:navigated', syncSidebarGroups);
        document.addEventListener('alpine:initialized', syncSidebarGroups);
    })();
</script>
