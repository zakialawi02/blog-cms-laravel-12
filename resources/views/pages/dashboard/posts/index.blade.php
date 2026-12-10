@section('title', $data['title'] ?? '')
@section('meta_description', '')

<x-app-layout>
    <section class="p-1 md:p-4">
        <div class="mb-3 text-xl font-medium">
            <h2>{{ $data['title'] ?? '' }} <a class="hover:text-accent dark:hover:text-accent" href={{ route('article.index') }} target="_blank"><i class="ri-external-link-line"></i></a></h2>
        </div>
        <x-card>
            <div class="mb-0 flex flex-col items-center justify-between gap-4 px-2 align-middle md:mb-3 md:flex-row">
                <div class="order-2 inline-block w-full self-start md:order-1">
                    <div class="text-lg font-semibold">
                        <p>Filter</p>
                    </div>
                    <div class="flex flex-row gap-1 md:gap-2" id="filter-container">
                        <div class="w-full md:w-auto">
                            <label class="mb-1 block text-sm text-gray-900 dark:text-white" for="status">Status</label>
                            <select class="mb-3 block w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 dark:focus:border-blue-500 dark:focus:ring-blue-500" id="status" name="status">
                                <option value="all">All</option>
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                                <option value="pending">Pending</option>
                                <option value="trash">Trash</option>
                            </select>
                        </div>
                        <div class="w-full md:w-auto">
                            <label class="mb-1 block text-sm text-gray-900 dark:text-white" for="category">Category</label>
                            <select class="mb-3 block w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 dark:focus:border-blue-500 dark:focus:ring-blue-500" id="category" name="category">
                                <option value="all">All Category</option>
                                <option value="uncategorized">Uncategorized</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->slug }}">{{ $category->category }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if (Auth::user()->role == 'superadmin')
                            <div class="w-full md:w-auto">
                                <label class="mb-1 block text-sm text-gray-900 dark:text-white" for="author">Author</label>
                                <select class="mb-3 block w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-400 dark:focus:border-blue-500 dark:focus:ring-blue-500" id="author" name="author">
                                    <option value="all">All Authors</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->username }}">{{ $user->username }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="order-1 min-w-max self-end md:order-2 md:self-auto">
                    <x-dashboard.primary-button href="{{ route('admin.posts.create') }}">
                        <i class="ri-file-add-line"></i>
                        <span>New Post</span>
                    </x-dashboard.primary-button>
                </div>
            </div>

            <div class="table-container">
                <table class="display table" id="myTable">
                    <thead>
                        <tr>
                            <th class="w-6" scope="col">
                                <input class="select-all-posts size-4 cursor-pointer rounded border-gray-300 text-back-primary focus:ring-back-primary dark:border-gray-600 dark:bg-gray-700" type="checkbox" aria-label="Select all posts on this page">
                            </th>
                            <th scope="col">#</th>
                            <th scope="col">Title</th>
                            <th scope="col">Category</th>
                            <th scope="col">Tags</th>
                            <th scope="col">Status</th>
                            <th scope="col">View</th>
                            <th scope="col">Author</th>
                            <th scope="col">Date</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Ajax datatable -->
                    </tbody>
                </table>
            </div>
        </x-card>
    </section>

    {{-- Floating bulk action bar: only shown while at least one post is checked --}}
    <div class="pointer-events-none fixed inset-x-0 bottom-10 z-40 flex translate-y-6 justify-center px-4 opacity-0 lg:ps-69 transition duration-200 ease-out" id="bulk-actions" role="region" aria-label="Bulk actions" aria-hidden="true" inert>
        <div class="flex max-w-full flex-wrap items-center gap-1 rounded-xl border border-white/10 bg-back-neutral p-1.5 text-sm text-back-light shadow-2xl shadow-black/25 dark:border-white/10 dark:bg-back-dark-base-300 dark:text-back-dark-light">
            <div class="flex items-center gap-2 py-1 pl-2 pr-3">
                <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-md bg-back-primary px-1.5 text-xs font-semibold tabular-nums text-back-light dark:bg-back-dark-primary" id="bulk-selected-count">0</span>
                <span class="whitespace-nowrap">selected</span>
            </div>

            <span class="hidden h-6 w-px bg-white/15 sm:block" aria-hidden="true"></span>

            @php($canPublish = in_array(Auth::user()->role, ['superadmin', 'admin'], true))
            <button class="bulk-action-btn inline-flex items-center gap-1.5 disabled:cursor-wait disabled:opacity-50 whitespace-nowrap rounded-lg px-3 py-1.5 font-medium text-emerald-300 transition hover:bg-emerald-500/15 hover:text-emerald-200 focus-visible:outline-2 focus-visible:outline-emerald-300" data-action="publish" data-mode="active" type="button">
                <i class="{{ $canPublish ? 'ri-send-plane-line' : 'ri-user-shared-line' }} text-base"></i>
                <span>{{ $canPublish ? 'Publish' : 'Submit for review' }}</span>
            </button>
            <button class="bulk-action-btn inline-flex items-center gap-1.5 disabled:cursor-wait disabled:opacity-50 whitespace-nowrap rounded-lg px-3 py-1.5 font-medium transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-back-light" data-action="draft" data-mode="active" type="button">
                <i class="ri-draft-line text-base"></i>
                <span>Set to draft</span>
            </button>
            <button class="bulk-action-btn inline-flex items-center gap-1.5 disabled:cursor-wait disabled:opacity-50 whitespace-nowrap rounded-lg px-3 py-1.5 font-medium text-red-300 transition hover:bg-red-500/15 hover:text-red-200 focus-visible:outline-2 focus-visible:outline-red-300" data-action="delete" data-mode="active" type="button">
                <i class="ri-delete-bin-line text-base"></i>
                <span>Move to trash</span>
            </button>
            <button class="bulk-action-btn inline-flex items-center gap-1.5 disabled:cursor-wait disabled:opacity-50 whitespace-nowrap rounded-lg px-3 py-1.5 font-medium transition hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-back-light" data-action="restore" data-mode="trash" type="button" hidden>
                <i class="ri-refresh-line text-base"></i>
                <span>Restore</span>
            </button>
            <button class="bulk-action-btn inline-flex items-center gap-1.5 disabled:cursor-wait disabled:opacity-50 whitespace-nowrap rounded-lg px-3 py-1.5 font-medium text-red-300 transition hover:bg-red-500/15 hover:text-red-200 focus-visible:outline-2 focus-visible:outline-red-300" data-action="force-delete" data-mode="trash" type="button" hidden>
                <i class="ri-delete-bin-2-line text-base"></i>
                <span>Delete permanently</span>
            </button>

            <span class="hidden h-6 w-px bg-white/15 sm:block" aria-hidden="true"></span>

            <button class="inline-flex size-8 items-center justify-center rounded-lg text-white/70 transition hover:bg-white/10 hover:text-white focus-visible:outline-2 focus-visible:outline-back-light" id="bulk-clear" type="button" title="Clear selection (Esc)" aria-label="Clear selection">
                <i class="ri-close-line text-lg"></i>
            </button>
        </div>
    </div>

    @include('components.dependencies._datatables')
    @push('javascript')
        <script>
            $(document).ready(function() {
                let urlParams = new URLSearchParams(window.location.search);
                let statusParam = urlParams.get('status') || 'all';
                let authorParam = urlParams.get('author') || 'all';
                let categoryParam = urlParams.get('category') || 'all';
                let pageParam = parseInt(urlParams.get('page')) || 1; // Ambil halaman dari URL
                let limitParam = parseInt(urlParams.get('limit')) || 10;

                // Set nilai dropdown berdasarkan URL
                $('#status').val(statusParam);
                $('#author').val(authorParam);
                $('#category').val(categoryParam);

                let table = new DataTable('#myTable', {
                    responsive: true,
                    scrollX: true,
                    processing: true,
                    serverSide: true,
                    displayStart: (pageParam - 1) * limitParam, // Atur posisi awal paging
                    pageLength: limitParam,
                    ajax: {
                        url: "{{ url()->full() }}",
                        data: function(d) {
                            d.status = $('#status').val(); // Filter Status
                            d.author = $('#author').val(); // Filter Author
                            d.category = $('#category').val(); // Filter Category
                        },
                        beforeSend: function() {
                            dt_showLoader("#myTable");
                        },
                        complete: function() {
                            dt_hideLoader();
                        }
                    },
                    lengthMenu: [
                        [10, 15, 25, 50, -1],
                        [10, 15, 25, 50, "All"]
                    ],
                    language: {
                        paginate: {
                            previous: '<i class="ri-arrow-left-s-line"></i>',
                            next: '<i class="ri-arrow-right-s-line"></i>'
                        }
                    },
                    order: [
                        [8, 'desc']
                    ],
                    columns: [{
                            data: 'id',
                            name: 'id',
                            orderable: false,
                            searchable: false,
                            className: 'all',
                            render: function(data, type, row, meta) {
                                return `<input type="checkbox" class="select-post size-4 cursor-pointer rounded border-gray-300 text-back-primary focus:ring-back-primary dark:border-gray-600 dark:bg-gray-700" value="${data}" aria-label="Select post">`;
                            }
                        },
                        {
                            data: 'DT_RowIndex',
                            name: 'DT_RowIndex',
                            orderable: false,
                            searchable: false
                        },
                        {
                            data: 'title',
                            name: 'title',
                        },
                        {
                            data: 'category',
                            name: 'category'
                        },
                        {
                            data: 'tags',
                            name: 'tags',
                            render: function(data, type, row, meta) {
                                return `<span class="line-clamp-1 truncate w-36">${data}</span>`;
                            }
                        },
                        {
                            data: 'status',
                            name: 'status'
                        },
                        {
                            data: 'total_views',
                            name: 'total_views',
                            orderable: true,
                            searchable: false,
                            render: function(data, type, row, meta) {
                                return `<span><i class="ri-eye-line"></i> ${data}</span>`;
                            }
                        },
                        {
                            data: 'author',
                            name: 'author'
                        },
                        {
                            data: 'created_at',
                            name: 'created_at'
                        },
                        {
                            data: 'action',
                            name: 'action',
                            orderable: false,
                            searchable: false
                        },
                    ],
                });

                // Delete post
                $('body').on('click', '.deletePost', function(e) {
                    e.preventDefault();
                    const slug = $(this).data('slug');
                    const url = `{{ route('admin.posts.destroy', ':slug') }}`.replace(':slug', slug);
                    ZkPopAlert.show({
                        message: "Are you sure you want to delete this post?",
                        confirmText: "Yes, delete it",
                        cancelText: "No, cancel",
                        onConfirm: () => {
                            ajaxRequestPost(url);
                        }
                    });
                });

                // Permanent Delete post
                $('body').on('click', '.permanentlyDeletePost', function(e) {
                    e.preventDefault();
                    const slug = $(this).data('slug');
                    const url = `{{ route('admin.posts.destroy-permanent', ':slug') }}`.replace(':slug', slug);
                    ZkPopAlert.show({
                        message: "Are you sure you want to delete permanently this post?",
                        confirmText: "Yes, delete it",
                        cancelText: "No, cancel",
                        onConfirm: () => {
                            ajaxRequestPost(url);
                        }
                    });
                });

                // Restore post
                $('body').on('click', '.restorePost', function(e) {
                    e.preventDefault();
                    const slug = $(this).data('slug');
                    const url = `{{ route('admin.posts.restore', ':slug') }}`.replace(':slug', slug);
                    ZkPopAlert.show({
                        message: "Are you sure you want to restore this post?",
                        confirmText: "Yes, restore it",
                        cancelText: "No, cancel",
                        confirmClass: "bg-green-600 hover:bg-green-800 text-back-light text-sm px-4 py-2 text-gray-900 border border-green-500 rounded-lg focus:z-10 focus:outline-none focus:ring-4 focus:ring-gray-100",
                        onConfirm: () => {
                            ajaxRequestPost(url, 'POST');
                        }
                    });
                });

                // Bulk selection
                function selectedPostIds() {
                    return $('#myTable .select-post:checked').map(function() {
                        return parseInt(this.value);
                    }).get();
                }

                function refreshBulkActions() {
                    const isTrash = $('#status').val() === 'trash';
                    const total = $('#myTable .select-post').length;
                    const count = selectedPostIds().length;

                    $('.bulk-action-btn').each(function() {
                        const visible = $(this).data('mode') === (isTrash ? 'trash' : 'active');
                        $(this).prop('hidden', !visible).prop('disabled', count === 0);
                    });
                    $('#bulk-selected-count').text(count);
                    $('.select-all-posts')
                        .prop('checked', total > 0 && count === total)
                        .prop('indeterminate', count > 0 && count < total);

                    const show = count > 0;
                    $('#bulk-actions')
                        .toggleClass('translate-y-6 opacity-0 pointer-events-none', !show)
                        .toggleClass('translate-y-0 opacity-100', show)
                        .attr('aria-hidden', show ? 'false' : 'true')
                        .prop('inert', !show);
                    // Keep the pagination reachable above the floating bar
                    $('section:has(#myTable)').toggleClass('pb-24', show);
                }

                function clearSelection() {
                    $('#myTable .select-post, .select-all-posts').prop('checked', false);
                    refreshBulkActions();
                }

                $('body').on('change', '.select-all-posts', function() {
                    $('#myTable .select-post').prop('checked', this.checked);
                    refreshBulkActions();
                });

                $('body').on('change', '#myTable .select-post', refreshBulkActions);

                $('#bulk-clear').on('click', clearSelection);
                $(document).on('keydown', function(e) {
                    if (e.key === 'Escape' && selectedPostIds().length > 0 && !$('#zk-popup-confirm:visible').length) {
                        clearSelection();
                    }
                });

                // Selection only covers the rows on screen, so reset it on every redraw
                table.on('draw', refreshBulkActions);

                const positiveConfirmClass = "text-sm px-4 py-2 text-white bg-green-600 rounded-lg hover:bg-green-700 focus:outline-none focus:ring-4 focus:ring-green-300 dark:focus:ring-green-800";
                const bulkConfirm = {
                    'publish': @if ($canPublish)
                        { message: 'Publish the selected post(s)? Posts without a publish date get today\'s date; existing dates are kept.', confirmText: 'Yes, publish', confirmClass: positiveConfirmClass },
                    @else
                        { message: 'Submit the selected post(s) for review?', confirmText: 'Yes, submit', confirmClass: positiveConfirmClass },
                    @endif
                    'draft': { message: 'Set the selected post(s) to draft?', confirmText: 'Yes, set to draft' },
                    'delete': { message: 'Move the selected post(s) to trash?', confirmText: 'Yes, move to trash' },
                    'restore': { message: 'Restore the selected post(s)?', confirmText: 'Yes, restore', confirmClass: positiveConfirmClass },
                    'force-delete': { message: 'Permanently delete the selected post(s)? This cannot be undone.', confirmText: 'Yes, delete permanently' },
                };

                $('body').on('click', '.bulk-action-btn', function(e) {
                    e.preventDefault();
                    const action = $(this).data('action');
                    const ids = selectedPostIds();
                    if (ids.length === 0) return;

                    ZkPopAlert.show({
                        message: `${bulkConfirm[action].message} (${ids.length} post)`,
                        confirmText: bulkConfirm[action].confirmText,
                        confirmClass: bulkConfirm[action].confirmClass,
                        cancelText: "No, cancel",
                        onConfirm: () => {
                            $('.bulk-action-btn').prop('disabled', true);
                            $.ajax({
                                type: 'POST',
                                url: "{{ route('admin.posts.bulk-action') }}",
                                data: { action: action, ids: ids },
                                success: function(response) {
                                    table.ajax.reload(null, false);
                                    MyZkToast.success(response.message);
                                },
                                error: function(error) {
                                    console.log(error);
                                    MyZkToast.error(`${error.statusText} <br> ${error.responseJSON?.message ?? ''}`);
                                    refreshBulkActions();
                                }
                            });
                        }
                    });
                });

                function ajaxRequestPost(url, type = 'DELETE') {
                    return $.ajax({
                        type: type,
                        url: url,
                        success: function(response) {
                            $('#myTable').DataTable().ajax.reload();
                            MyZkToast.success(response.message);
                        },
                        error: function(error) {
                            console.log(error);
                            MyZkToast.error(`${error.statusText} <br> ${error.responseJSON.message}`)
                        }
                    });
                }

                // Fungsi untuk memperbarui URL dengan parameter baru
                function updateURLParams() {
                    let status = $('#status').val();
                    let author = $('#author').val();
                    let category = $('#category').val();
                    let page = table.page() + 1; // Ambil halaman saat ini (DataTables mulai dari 0)
                    let limit = table.page.len(); // Ambil jumlah data per halaman
                    let url = new URL(window.location.href);
                    url.searchParams.set('status', status);
                    url.searchParams.set('author', author);
                    url.searchParams.set('category', category);
                    url.searchParams.set('page', page);
                    url.searchParams.set('limit', limit);

                    window.history.replaceState({}, '', url);
                }
                // Event listener untuk filter dropdown
                $('#status, #author, #category').on('change', function() {
                    updateURLParams();
                    table.ajax.reload(); // Reload DataTables
                });
                // Event listener untuk paging
                table.on('page.dt', function() {
                    updateURLParams();
                });
                // Event listener tambahan untuk perubahan limit dropdown DataTables
                $('.dt-length select').on('change', function() {
                    updateURLParams();
                });
            });
        </script>
    @endpush
</x-app-layout>
