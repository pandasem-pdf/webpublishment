@extends('layouts.app')

@section('eyebrow', 'Help centre')
@section('title', 'User manual')
@section('subtitle', 'Short, role-aware guides with real screenshots from this training system. Search, filter, tick off steps and open any screen to follow along.')

@section('actions')
    <button class="btn btn-ghost" type="button" id="manual-print">Print guide</button>
    <a class="btn btn-secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
@endsection

@section('content')
    @php($currentRole = auth()->user()->role->value)

    <div class="manual" id="manual" data-current-role="{{ $currentRole }}">
        <section class="card manual-hero" aria-labelledby="manual-intro-title">
            <div class="card-body manual-hero-grid">
                <div>
                    <p class="eyebrow">Welcome aboard</p>
                    <h2 id="manual-intro-title">Learn the system by doing</h2>
                    <p class="manual-lead">
                        This manual follows the same maintenance workflow used on Seri Ilmu. Pick your role,
                        search for a task, then open the real screen and work through the numbered steps.
                        Your ticked steps are saved in this browser.
                    </p>
                    <p class="hint">All vessels, assets, records and people are synthetic teaching data. Never enter real vessel information.</p>
                </div>

                <div class="manual-toolbox">
                    <label class="field manual-search-field">
                        <span>Search the manual</span>
                        <input id="manual-search" type="search" placeholder="Try: close a work order, issue stock, overdue" autocomplete="off">
                    </label>
                    <p id="manual-search-status" class="manual-search-status" role="status" aria-live="polite">Type to filter the guides.</p>

                    <div class="manual-roles" role="group" aria-label="Filter guides by role">
                        <button class="manual-role-btn" type="button" data-role="all" aria-pressed="false">All roles</button>
                        <button class="manual-role-btn" type="button" data-role="chief_engineer" aria-pressed="false">Chief Engineer{{ $currentRole === 'chief_engineer' ? ' (you)' : '' }}</button>
                        <button class="manual-role-btn" type="button" data-role="technician" aria-pressed="false">Technician{{ $currentRole === 'technician' ? ' (you)' : '' }}</button>
                        <button class="manual-role-btn" type="button" data-role="viewer" aria-pressed="false">Viewer{{ $currentRole === 'viewer' ? ' (you)' : '' }}</button>
                    </div>

                    <div class="manual-progress">
                        <div class="manual-progress-copy">
                            <strong>Your checklist</strong>
                            <span id="manual-progress-text">0 of 0 steps complete</span>
                        </div>
                        <div class="manual-progress-track" aria-hidden="true"><span id="manual-progress-bar"></span></div>
                        <button class="btn btn-ghost btn-small" type="button" id="manual-progress-reset">Reset ticks</button>
                    </div>
                </div>
            </div>
        </section>

        <nav class="card manual-jump" aria-label="Manual sections">
            <a href="#manual-start">Start here</a>
            <a href="#manual-guides">Guided walkthroughs</a>
            <a href="#manual-rules">Rules at a glance</a>
            <a href="#manual-permissions">Who can do what</a>
            <a href="#manual-faq">Common questions</a>
        </nav>

        <section class="manual-section" id="manual-start" aria-labelledby="manual-start-title">
            <div class="section-heading">
                <p class="eyebrow">Step 1</p>
                <h2 id="manual-start-title">Start here: your role in four steps</h2>
                <p class="muted">Tick each step as you finish it. The link beside a step takes you straight to the screen.</p>
            </div>

            <div class="manual-role-cards">
                <article class="manual-role-card manual-filterable" data-roles="chief_engineer" data-keywords="chief engineer plan assign close approve audit stock create order checklist getting started">
                    <div class="manual-role-card-head">
                        <h3>Chief Engineer</h3>
                        <span class="badge badge-chief">Plan · approve · improve</span>
                    </div>
                    <p>You own the schedule, approve completed work and keep the stock ledger honest.</p>
                    <ol class="manual-path">
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="chief-1"><span>Check the dashboard for overdue and low-stock warnings.</span></label>
                            <a href="{{ route('dashboard') }}">Dashboard</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="chief-2"><span>Review a plan and confirm its trigger and interval.</span></label>
                            <a href="{{ route('plans.index') }}">Plans</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="chief-3"><span>Open a work order, assign a technician or respond to a submission.</span></label>
                            <a href="{{ route('work-orders.index') }}">Work orders</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="chief-4"><span>Close a reviewed order and check that the plan baseline moved once.</span></label>
                            <a href="{{ route('reports.index') }}">Reports</a>
                        </li>
                    </ol>
                </article>

                <article class="manual-role-card manual-filterable" data-roles="technician" data-keywords="technician start submit meter reading assigned work order spare issue checklist getting started">
                    <div class="manual-role-card-head">
                        <h3>Technician</h3>
                        <span class="badge badge-tech">Run · record · submit</span>
                    </div>
                    <p>You only see work orders assigned to you. Start them, record evidence and submit for review.</p>
                    <ol class="manual-path">
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="tech-1"><span>Open Work orders and select one assigned to you.</span></label>
                            <a href="{{ route('work-orders.index') }}">Work orders</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="tech-2"><span>Press Start work order so the system records who began the task.</span></label>
                            <a href="{{ route('work-orders.index') }}">Find your order</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="tech-3"><span>Record a meter reading or issue a spare if the job needs one.</span></label>
                            <a href="{{ route('assets.index') }}">Assets</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="tech-4"><span>Submit the completion date, hours and evidence.</span></label>
                            <a href="{{ route('work-orders.index') }}">Submit your order</a>
                        </li>
                    </ol>
                </article>

                <article class="manual-role-card manual-filterable" data-roles="viewer" data-keywords="viewer read only register csv report observe checklist getting started">
                    <div class="manual-role-card-head">
                        <h3>Viewer</h3>
                        <span class="badge badge-viewer">Read-only · no changes</span>
                    </div>
                    <p>You can inspect every register and export CSV reports, but every change action is hidden or refused.</p>
                    <ol class="manual-path">
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="view-1"><span>Read the dashboard counts and understand what “due” means.</span></label>
                            <a href="{{ route('dashboard') }}">Dashboard</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="view-2"><span>Inspect an asset and its latest running hours.</span></label>
                            <a href="{{ route('assets.index') }}">Assets</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="view-3"><span>Follow a work order through its lifecycle states.</span></label>
                            <a href="{{ route('work-orders.index') }}">Work orders</a>
                        </li>
                        <li class="manual-step">
                            <label><input type="checkbox" class="manual-step-check" data-step="view-4"><span>Download a CSV register and compare it with the screen.</span></label>
                            <a href="{{ route('reports.index') }}">Reports</a>
                        </li>
                    </ol>
                </article>
            </div>
        </section>

        <section class="manual-section" id="manual-guides" aria-labelledby="manual-guides-title">
            <div class="section-heading">
                <p class="eyebrow">Step 2</p>
                <h2 id="manual-guides-title">Guided walkthroughs</h2>
                <p class="muted">Open a guide, follow the steps on the real screen, then click any screenshot to enlarge it.</p>
            </div>

            <div class="manual-topics">
                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="sign in login sign out logout demo account password role synthetic credentials" open>
                    <summary>
                        <span class="manual-topic-index">01</span>
                        <span><strong>Sign in and sign out</strong><small>Start a session and leave it safely</small></span>
                        <span class="manual-topic-role">All roles</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Enter the demonstration email and password supplied with your local setup.</li>
                            <li>Choose <strong>Remember this device</strong> only on a private training machine.</li>
                            <li>After sign-in, check the name and role badge in the top-right corner — it controls which actions you see.</li>
                            <li>Use <strong>Sign out</strong> in the top-right corner when you finish.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/login.png') }}" data-caption="Sign-in screen with email, password, remember-device option and the assessed workflow summary." aria-label="Enlarge sign-in screenshot">
                                <img src="{{ asset('manual/login.png') }}" alt="Sign-in screen with the demonstration credentials fields" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — sign-in screen</strong><span>The role you sign in with determines your whole session.</span></figcaption>
                        </figure>
                        <div class="notice"><strong>Teaching account only</strong><p>Do not use real crew credentials or enter real vessel information anywhere in this prototype.</p></div>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="dashboard overview counts due overdue incomplete active work orders low stock attention schedule">
                    <summary>
                        <span class="manual-topic-index">02</span>
                        <span><strong>Read the dashboard</strong><small>Find today's due work at a glance</small></span>
                        <span class="manual-topic-role">All roles</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Read the four count cards: assets, due or overdue plans, active work orders and low-stock items.</li>
                            <li>In the <strong>Maintenance due schedule</strong> table, check the state badge: Not due, Due, Overdue or Incomplete.</li>
                            <li>Use the <strong>Active order</strong> column to see whether a plan already has an open, in-progress or submitted order.</li>
                            <li>Follow a plan code to inspect its trigger, baseline and latest reading.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/dashboard.png') }}" data-caption="Dashboard with count cards, the maintenance due schedule and active work-order shortcuts." aria-label="Enlarge dashboard screenshot">
                                <img src="{{ asset('manual/dashboard.png') }}" alt="Dashboard showing due plans, active work orders and low-stock items" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — dashboard</strong><span>“Due” includes overdue; a dual plan is counted only once.</span></figcaption>
                        </figure>
                        <a class="btn btn-ghost btn-small" href="{{ route('dashboard') }}">Open the dashboard</a>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="plans plan calendar hours running dual trigger interval baseline due date threshold incomplete meter reading">
                    <summary>
                        <span class="manual-topic-index">03</span>
                        <span><strong>Understand maintenance plans</strong><small>Calendar, running-hours and dual triggers</small></span>
                        <span class="manual-topic-role">All roles</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open the Plans register and look at the <strong>Trigger</strong> column.</li>
                            <li><strong>Calendar</strong> plans are due on the last completion date plus the interval in days; they become overdue after that date.</li>
                            <li><strong>Running hours</strong> plans are due when the latest meter reading reaches the last completion hours plus the interval.</li>
                            <li><strong>Dual</strong> plans use OR: either the date or the hours threshold can make the plan due.</li>
                            <li>If a baseline or meter reading is missing, the result is <strong>Incomplete</strong> — never zero and never “not due”.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/plans.png') }}" data-caption="Plans register with codes, assets, trigger types, intervals and current due states." aria-label="Enlarge plans screenshot">
                                <img src="{{ asset('manual/plans.png') }}" alt="Maintenance plans register with calendar, hours and dual triggers" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — plans register</strong><span>Each plan stores its own baseline and interval.</span></figcaption>
                        </figure>
                        <a class="btn btn-ghost btn-small" href="{{ route('plans.index') }}">Open plans</a>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="work order register state open in progress submitted closed lifecycle reference assignee filter search">
                    <summary>
                        <span class="manual-topic-index">04</span>
                        <span><strong>Follow a work order</strong><small>From open to closed</small></span>
                        <span class="manual-topic-role">All roles</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open the Work orders register. Technicians see only orders assigned to them; Chief Engineers and Viewers see all.</li>
                            <li>Filter by state or search by reference, then open a row to see its detail screen.</li>
                            <li>The lifecycle track shows <strong>Open → In progress → Submitted → Closed</strong>.</li>
                            <li>A returned order goes back to In progress and keeps the earlier submission in the history table.</li>
                            <li>Only closing an order advances the plan baseline, using the approved actual date and hours.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/work-orders.png') }}" data-caption="Work-order register with state badges, assignees and filter controls." aria-label="Enlarge work-order register screenshot">
                                <img src="{{ asset('manual/work-orders.png') }}" alt="Work-order register showing references and lifecycle states" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — work-order register</strong><span>The list and every export use the same records.</span></figcaption>
                        </figure>
                        <a class="btn btn-ghost btn-small" href="{{ route('work-orders.index') }}">Open work orders</a>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="technician,chief_engineer" data-keywords="technician start work submit completion date hours evidence in progress assigned order">
                    <summary>
                        <span class="manual-topic-index">05</span>
                        <span><strong>Run and submit a work order</strong><small>For the assigned Technician or Chief Engineer</small></span>
                        <span class="manual-topic-role">Technician · Chief</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open an assigned order that is still <strong>Open</strong> and press <strong>Start work order</strong>.</li>
                            <li>Do the task on the real asset. Record a meter reading or issue a spare from the relevant screen if needed.</li>
                            <li>Press <strong>Submit completion</strong>. Enter the actual completion date, the actual running hours when required, and clear evidence of the work.</li>
                            <li>Confirm the state changes to <strong>Submitted</strong>. If the Chief returns it, read the reason and resubmit with updated evidence.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/work-order-review.png') }}" data-caption="Work-order detail with lifecycle track, completion fields and the chief-review action panel." aria-label="Enlarge work-order detail screenshot">
                                <img src="{{ asset('manual/work-order-review.png') }}" alt="Work-order detail showing the action panel and submission history" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — order detail</strong><span>The action panel only shows buttons your role is allowed to use.</span></figcaption>
                        </figure>
                        <div class="notice"><strong>Important</strong><p>Starting or submitting never moves the plan's baseline. Only an approved closure does.</p></div>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="chief_engineer" data-keywords="chief engineer create work order assign technician plan due open order one active">
                    <summary>
                        <span class="manual-topic-index">06</span>
                        <span><strong>Create and assign an order</strong><small>Chief Engineer only</small></span>
                        <span class="manual-topic-role">Chief Engineer</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open <strong>Work orders → Open work order</strong> and choose the maintenance plan.</li>
                            <li>Enter a due date and add clear task notes. The system creates an <strong>Open</strong> order with a reference.</li>
                            <li>On the new order, use <strong>Assign Technician</strong> to choose who will do the work, or leave it unassigned until you decide.</li>
                            <li>Only one active order is allowed per plan. If a plan already has an open, in-progress or submitted order, create no second one.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/work-order-create.png') }}" data-caption="Create work-order form with plan selection, due date and task notes." aria-label="Enlarge create work-order screenshot">
                                <img src="{{ asset('manual/work-order-create.png') }}" alt="Create work-order form with plan and due-date fields" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — create order</strong><span>Choose the plan that needs maintenance, not just the asset.</span></figcaption>
                        </figure>
                        <a class="btn btn-ghost btn-small" href="{{ route('work-orders.create') }}">Open the form</a>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="chief_engineer" data-keywords="chief engineer review return reason approve close baseline completion notes audit transaction">
                    <summary>
                        <span class="manual-topic-index">07</span>
                        <span><strong>Review, return or close</strong><small>Chief Engineer approval decisions</small></span>
                        <span class="manual-topic-role">Chief Engineer</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open a <strong>Submitted</strong> order and read the actual date, hours, evidence and submission history.</li>
                            <li>If the work is incomplete, use <strong>Return to Technician</strong> and write a specific reason — the reason is required and is kept in the history.</li>
                            <li>If the work is acceptable, add closure notes and press <strong>Close work order</strong>.</li>
                            <li>Closing advances the calendar and/or hours baseline from the approved completion values in one transaction. A second close is refused.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/work-order-review.png') }}" data-caption="Submitted order with Return to Technician and Approve and close actions visible to the Chief Engineer." aria-label="Enlarge chief review screenshot">
                                <img src="{{ asset('manual/work-order-review.png') }}" alt="Submitted work order with return and close actions" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — review actions</strong><span>Return needs a reason; close is final and auditable.</span></figcaption>
                        </figure>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="chief_engineer,technician" data-keywords="asset meter reading running hours latest reading record hours update">
                    <summary>
                        <span class="manual-topic-index">08</span>
                        <span><strong>Record a meter reading</strong><small>Keep running-hour plans accurate</small></span>
                        <span class="manual-topic-role">Chief · Technician</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open the asset from the Assets register or from a work order.</li>
                            <li>Check the latest reading shown on the asset screen.</li>
                            <li>Enter the new running hours and the reading date in the meter-reading form, then save.</li>
                            <li>Reopen the plan: an hours or dual plan may now become Due. The plan baseline itself has not changed.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/asset-meter.png') }}" data-caption="Asset detail with the meter-reading form and latest running-hours history." aria-label="Enlarge asset meter-reading screenshot">
                                <img src="{{ asset('manual/asset-meter.png') }}" alt="Asset detail with running hours and meter-reading form" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — asset detail</strong><span>A new reading affects due state, not the completion baseline.</span></figcaption>
                        </figure>
                        <a class="btn btn-ghost btn-small" href="{{ route('assets.index') }}">Open assets</a>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="chief_engineer,technician" data-keywords="spare stock issue adjustment movement quantity on hand reorder level negative balance reason ledger">
                    <summary>
                        <span class="manual-topic-index">09</span>
                        <span><strong>Issue or adjust spare stock</strong><small>Keep a traceable stock ledger</small></span>
                        <span class="manual-topic-role">Chief · Technician</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open a spare item from the Spares register and check quantity on hand, reorder level and movement history.</li>
                            <li>For a genuine use of stock, enter a positive issue quantity and link it to an in-progress work order where possible.</li>
                            <li>For a correction, use the adjustment form and always give a reason. Corrections never overwrite the ledger.</li>
                            <li>An issue larger than the balance is rejected; the system never allows a negative quantity.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/spare-issue.png') }}" data-caption="Spare-item detail with quantity on hand, issue form, adjustment form and movement ledger." aria-label="Enlarge spare stock screenshot">
                                <img src="{{ asset('manual/spare-issue.png') }}" alt="Spare item detail with stock issue and adjustment forms" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — spare item</strong><span>Every change is a signed movement with a reason.</span></figcaption>
                        </figure>
                        <a class="btn btn-ghost btn-small" href="{{ route('spares.index') }}">Open spares</a>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="reports csv export maintenance due work orders stock register download">
                    <summary>
                        <span class="manual-topic-index">10</span>
                        <span><strong>Export reports</strong><small>CSV registers for marking and reconciliation</small></span>
                        <span class="manual-topic-role">All roles</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open Reports to see the due reconciliation table beside the three download cards.</li>
                            <li>Download the maintenance due, work-order or stock CSV as needed.</li>
                            <li>Compare the export with the screen: both use the same records and the same due calculation.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/reports.png') }}" data-caption="Reports page with CSV download cards and the maintenance due reconciliation table." aria-label="Enlarge reports screenshot">
                                <img src="{{ asset('manual/reports.png') }}" alt="Reports page with CSV download cards and due reconciliation" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — reports</strong><span>Exports include the cause of each due state.</span></figcaption>
                        </figure>
                        <a class="btn btn-ghost btn-small" href="{{ route('reports.index') }}">Open reports</a>
                    </div>
                </details>

                <details class="manual-topic manual-filterable" data-roles="chief_engineer" data-keywords="audit event trail chief engineer actor timestamp action history accountability">
                    <summary>
                        <span class="manual-topic-index">11</span>
                        <span><strong>Read the audit trail</strong><small>Chief Engineer only</small></span>
                        <span class="manual-topic-role">Chief Engineer</span>
                    </summary>
                    <div class="manual-topic-body">
                        <ol class="manual-steps">
                            <li>Open Audit from the top navigation to see recorded actions across the system.</li>
                            <li>Read the actor, action, subject and timestamp columns to reconstruct what happened.</li>
                            <li>Use the trail with the work-order submission history and stock movements when reconciling a task.</li>
                        </ol>
                        <figure class="manual-shot">
                            <button class="manual-shot-open" type="button" data-full="{{ asset('manual/audit.png') }}" data-caption="Audit register with actor, action, subject and timestamp columns." aria-label="Enlarge audit trail screenshot">
                                <img src="{{ asset('manual/audit.png') }}" alt="Audit event register with actor and action columns" loading="lazy">
                                <span class="manual-shot-zoom">Click to enlarge</span>
                            </button>
                            <figcaption><strong>Screenshot — audit trail</strong><span>The audit page is hidden from other roles.</span></figcaption>
                        </figure>
                    </div>
                </details>
            </div>
        </section>

        <section class="manual-section" id="manual-rules" aria-labelledby="manual-rules-title">
            <div class="section-heading">
                <p class="eyebrow">Step 3</p>
                <h2 id="manual-rules-title">Rules at a glance</h2>
                <p class="muted">These are the non-negotiable rules behind every screen and export.</p>
            </div>
            <div class="manual-rule-grid">
                <article class="manual-rule manual-filterable" data-roles="all" data-keywords="calendar due equality overdue after date baseline interval days">
                    <strong>Calendar</strong>
                    <p>Due when the last completion date plus the interval is reached. Overdue after that date.</p>
                </article>
                <article class="manual-rule manual-filterable" data-roles="all" data-keywords="running hours meter reading due equality threshold interval hours">
                    <strong>Running hours</strong>
                    <p>Due when the latest meter reading reaches the last completion hours plus the interval.</p>
                </article>
                <article class="manual-rule manual-filterable" data-roles="all" data-keywords="dual trigger OR either calendar hours not AND">
                    <strong>Dual plans</strong>
                    <p>OR, never AND. Either the date or the hours threshold can make the plan due.</p>
                </article>
                <article class="manual-rule manual-filterable" data-roles="all" data-keywords="missing data incomplete not zero baseline reading no value">
                    <strong>Missing data</strong>
                    <p>Missing baseline or reading shows <em>Incomplete</em>, not zero and not “not due”.</p>
                </article>
                <article class="manual-rule manual-filterable" data-roles="all" data-keywords="baseline only advances on close transaction actual completion date hours not open start submit return">
                    <strong>Baselines</strong>
                    <p>Opening, starting, submitting or returning never advances a plan. Only approved closure does.</p>
                </article>
                <article class="manual-rule manual-filterable" data-roles="all" data-keywords="one active order per plan partial unique index open in progress submitted">
                    <strong>One active order</strong>
                    <p>A plan may have only one open, in-progress or submitted order at a time.</p>
                </article>
                <article class="manual-rule manual-filterable" data-roles="all" data-keywords="stock service ledger signed movement corrections reason no negative quantity">
                    <strong>Stock ledger</strong>
                    <p>All changes are signed movements. Corrections need a reason; balances cannot go negative.</p>
                </article>
                <article class="manual-rule manual-filterable" data-roles="all" data-keywords="visibility technician assigned orders chief viewer all orders csv export">
                    <strong>Visibility</strong>
                    <p>Technicians see only assigned work orders on every list, detail screen and CSV export.</p>
                </article>
            </div>
        </section>

        <section class="manual-section" id="manual-permissions" aria-labelledby="manual-permissions-title">
            <div class="section-heading">
                <p class="eyebrow">Step 4</p>
                <h2 id="manual-permissions-title">Who can do what</h2>
                <p class="muted">If a button is not shown for your role, the server will also refuse the request.</p>
            </div>
            <section class="card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Action</th><th>Chief Engineer</th><th>Technician</th><th>Viewer</th></tr></thead>
                        <tbody>
                            <tr class="manual-filterable" data-roles="all" data-keywords="view dashboard assets plans work orders spares reports read see">
                                <td>Read registers, plans and reports</td><td>Yes</td><td>Yes</td><td>Yes</td>
                            </tr>
                            <tr class="manual-filterable" data-roles="chief_engineer,technician" data-keywords="meter reading running hours record asset">
                                <td>Record meter readings</td><td>Yes</td><td>Yes</td><td>No</td>
                            </tr>
                            <tr class="manual-filterable" data-roles="chief_engineer" data-keywords="create work order plan assign technician">
                                <td>Create and assign work orders</td><td>Yes</td><td>No</td><td>No</td>
                            </tr>
                            <tr class="manual-filterable" data-roles="chief_engineer,technician" data-keywords="start work submit completion evidence assigned">
                                <td>Start and submit assigned work</td><td>Yes</td><td>Assigned only</td><td>No</td>
                            </tr>
                            <tr class="manual-filterable" data-roles="chief_engineer" data-keywords="return reason close approve baseline audit">
                                <td>Return or close work orders</td><td>Yes</td><td>No</td><td>No</td>
                            </tr>
                            <tr class="manual-filterable" data-roles="chief_engineer,technician" data-keywords="issue spare stock adjustment reason">
                                <td>Issue and adjust spare stock</td><td>Yes</td><td>Issue only</td><td>No</td>
                            </tr>
                            <tr class="manual-filterable" data-roles="chief_engineer" data-keywords="audit trail event log">
                                <td>Open the audit trail</td><td>Yes</td><td>No</td><td>No</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>

        <section class="manual-section" id="manual-faq" aria-labelledby="manual-faq-title">
            <div class="section-heading">
                <p class="eyebrow">Step 5</p>
                <h2 id="manual-faq-title">Common questions</h2>
                <p class="muted">Quick answers to the situations that confuse new users.</p>
            </div>
            <div class="manual-topics">
                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="why plan not due incomplete missing baseline meter reading zero">
                    <summary><strong>Why does a plan show Incomplete instead of Not due?</strong></summary>
                    <div class="manual-topic-body">
                        <p>A baseline date, baseline hours or latest meter reading is missing. The calculator refuses to invent a number, so it reports Incomplete. Add the missing data, then recheck the plan.</p>
                    </div>
                </details>
                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="dual plan one due both thresholds OR calendar hours">
                    <summary><strong>A dual plan is due on hours but the date is future. Is that right?</strong></summary>
                    <div class="manual-topic-body">
                        <p>Yes. Dual plans use OR. Reaching either threshold makes the plan Due, and the state badge tells you which threshold caused it.</p>
                    </div>
                </details>
                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="baseline did not move after submit start open only close approval">
                    <summary><strong>I submitted an order. Why did the plan baseline not move?</strong></summary>
                    <div class="manual-topic-body">
                        <p>By design. Starting and submitting only record progress. The Chief Engineer's approved closure is the single event that advances the baseline from the actual completion values.</p>
                    </div>
                </details>
                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="technician cannot see other work orders visibility assigned">
                    <summary><strong>A Technician cannot see a colleague's order. Is that a bug?</strong></summary>
                    <div class="manual-topic-body">
                        <p>No. Visibility rules apply to every work-order list, detail screen, related load and CSV export. Ask a Chief Engineer if work needs to be reassigned.</p>
                    </div>
                </details>
                <details class="manual-topic manual-filterable" data-roles="all" data-keywords="stock issue rejected negative quantity reorder correction adjustment">
                    <summary><strong>Why was my stock issue rejected?</strong></summary>
                    <div class="manual-topic-body">
                        <p>The quantity must be positive and no larger than the balance. If the records are wrong, use the adjustment form with a clear reason instead of forcing an issue.</p>
                    </div>
                </details>
            </div>
        </section>

        <div class="notice manual-endnote">
            <strong>Using this manual</strong>
            <p>Guides describe the teaching scenario, not approved shipboard procedure. If the screen and this manual disagree, trust the screen and report the difference to your supervisor.</p>
        </div>
    </div>

    <dialog class="manual-lightbox" id="manual-lightbox" aria-labelledby="manual-lightbox-caption">
        <div class="manual-lightbox-bar">
            <strong>Screenshot</strong>
            <button class="btn btn-ghost btn-small" type="button" id="manual-lightbox-close">Close</button>
        </div>
        <img id="manual-lightbox-image" src="" alt="">
        <p id="manual-lightbox-caption" class="hint"></p>
    </dialog>
@endsection

@pushOnce('scripts')
    <script>
        (() => {
            const root = document.getElementById('manual');
            if (! root) {
                return;
            }

            const search = document.getElementById('manual-search');
            const status = document.getElementById('manual-search-status');
            const roleButtons = [...root.querySelectorAll('.manual-role-btn')];
            const filterable = [...root.querySelectorAll('.manual-filterable')];
            const steps = [...root.querySelectorAll('.manual-step-check')];
            const progressText = document.getElementById('manual-progress-text');
            const progressBar = document.getElementById('manual-progress-bar');
            const roleLabels = Object.fromEntries(roleButtons.map((button) => [button.dataset.role, button.textContent.trim()]));
            const storageKey = `cmms-manual-progress-${root.dataset.currentRole}`;

            let activeRole = root.dataset.currentRole;

            const restoreSteps = () => {
                try {
                    return new Set(JSON.parse(localStorage.getItem(storageKey) || '[]'));
                } catch (exception) {
                    return new Set();
                }
            };

            let completed = restoreSteps();

            const matchesRole = (element) => {
                if (activeRole === 'all') {
                    return true;
                }

                const roles = (element.dataset.roles || 'all').split(',').map((role) => role.trim());
                return roles.includes('all') || roles.includes(activeRole);
            };

            const visibleSteps = () => steps.filter((step) => ! step.closest('[hidden]'));

            const updateProgress = () => {
                const visible = visibleSteps();
                const done = visible.filter((step) => step.checked).length;
                progressText.textContent = `${done} of ${visible.length} steps complete`;
                progressBar.style.width = `${visible.length ? (done / visible.length) * 100 : 0}%`;
            };

            const applyFilters = () => {
                const term = search.value.trim().toLowerCase();
                let shown = 0;

                filterable.forEach((element) => {
                    const haystack = `${element.textContent} ${element.dataset.keywords || ''}`.toLowerCase();
                    const visible = matchesRole(element) && (! term || haystack.includes(term));
                    element.hidden = ! visible;

                    if (visible) {
                        shown++;
                    }
                });

                roleButtons.forEach((button) => {
                    const selected = button.dataset.role === activeRole;
                    button.classList.toggle('is-active', selected);
                    button.setAttribute('aria-pressed', selected ? 'true' : 'false');
                });

                status.textContent = term
                    ? `${shown} section${shown === 1 ? '' : 's'} match “${search.value.trim()}”.`
                    : `${shown} section${shown === 1 ? '' : 's'} shown for ${roleLabels[activeRole] || activeRole}.`;

                updateProgress();
            };

            roleButtons.forEach((button) => {
                button.addEventListener('click', () => {
                    activeRole = button.dataset.role;
                    applyFilters();
                });
            });

            search.addEventListener('input', applyFilters);

            steps.forEach((step) => {
                step.checked = completed.has(step.dataset.step);
                step.addEventListener('change', () => {
                    if (step.checked) {
                        completed.add(step.dataset.step);
                    } else {
                        completed.delete(step.dataset.step);
                    }

                    localStorage.setItem(storageKey, JSON.stringify([...completed]));
                    updateProgress();
                });
            });

            document.getElementById('manual-progress-reset').addEventListener('click', () => {
                completed.clear();
                localStorage.setItem(storageKey, '[]');
                steps.forEach((step) => {
                    step.checked = false;
                });
                updateProgress();
            });

            document.getElementById('manual-print').addEventListener('click', () => {
                search.value = '';
                activeRole = 'all';
                root.querySelectorAll('details').forEach((detail) => {
                    detail.open = true;
                });
                applyFilters();
                window.print();
            });

            const lightbox = document.getElementById('manual-lightbox');
            const lightboxImage = document.getElementById('manual-lightbox-image');
            const lightboxCaption = document.getElementById('manual-lightbox-caption');

            root.querySelectorAll('.manual-shot-open').forEach((button) => {
                button.addEventListener('click', () => {
                    const image = button.querySelector('img');
                    lightboxImage.src = button.dataset.full;
                    lightboxImage.alt = image.alt;
                    lightboxCaption.textContent = button.dataset.caption || image.alt;
                    lightbox.showModal();
                });
            });

            document.getElementById('manual-lightbox-close').addEventListener('click', () => lightbox.close());
            lightbox.addEventListener('click', (event) => {
                if (event.target === lightbox) {
                    lightbox.close();
                }
            });

            applyFilters();
        })();
    </script>
@endpushonce
