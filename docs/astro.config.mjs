import { defineSilarhiDocs } from '@silarhi/docs-kit'

export default defineSilarhiDocs({
    slug: 'time-bundle',
    title: 'Time Bundle',
    description:
        'Time zones for Symfony: UTC for storage and machines, one app zone for the rules, a user zone for display, calendar dates never converted.',
    sidebar: [
        { label: 'Getting started', items: [{ autogenerate: { directory: 'getting-started' } }] },
        { label: 'Guides', items: [{ autogenerate: { directory: 'guides' } }] },
        { label: 'Reference', items: [{ autogenerate: { directory: 'reference' } }] },
        { label: 'Upgrading', items: [{ autogenerate: { directory: 'upgrading' } }] },
    ],
})
