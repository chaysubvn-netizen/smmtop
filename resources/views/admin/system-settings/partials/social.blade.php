<!-- SEO Mạng xã hội Tab -->
<div class="tab-pane fade" id="social" role="tabpanel">
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="card-title mb-0">
                <i class="ti ti-share me-2"></i>SEO Mạng xã hội
            </h5>
        </div>
        <div class="card-body">
            <div class="mb-4">
                <h6 class="mb-3 fw-semibold">
                    <i class="ti ti-brand-facebook me-2"></i>Open Graph (Facebook)
                </h6>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">OG Title</label>

                        </div>
                        <input type="text" class="form-control" name="og_title" id="og_title"
                            value="{{ old('og_title', $site->og_title) }}" placeholder="OG Title">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">OG Image</label>
                        <input type="file" class="form-control mb-2" name="og_image" accept="image/*">
                        @if ($site->og_image)
                            <div class="border rounded p-2 text-center">
                                <img src="{{ $site->og_image }}" alt="OG Image"
                                    style="max-width: 100%; max-height: 150px;" class="img-thumbnail">
                            </div>
                        @endif
                    </div>
                    <div class="col-12 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">OG Description</label>

                        </div>
                        <textarea class="form-control" name="og_description" id="og_description" rows="2"
                            placeholder="OG Description">{{ old('og_description', $site->og_description) }}</textarea>
                    </div>
                </div>
            </div>

            <hr>

            <div class="mt-4">
                <h6 class="mb-3 fw-semibold">
                    <i class="ti ti-brand-twitter me-2"></i>Twitter Card
                </h6>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Twitter Card Type</label>
                        <select class="form-control fw-semibold" name="twitter_card">
                            <option value="summary"
                                {{ old('twitter_card', $site->twitter_card) == 'summary' ? 'selected' : '' }}>
                                Summary</option>
                            <option value="summary_large_image"
                                {{ old('twitter_card', $site->twitter_card) == 'summary_large_image' ? 'selected' : '' }}>
                                Summary Large Image</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Twitter Image</label>
                        <input type="file" class="form-control mb-2" name="twitter_image"
                            accept="image/*">
                        @if ($site->twitter_image)
                            <div class="border rounded p-2 text-center">
                                <img src="{{ $site->twitter_image }}" alt="Twitter Image"
                                    style="max-width: 100%; max-height: 150px;" class="img-thumbnail">
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">Twitter Title</label>

                        </div>
                        <input type="text" class="form-control" name="twitter_title" id="twitter_title"
                            value="{{ old('twitter_title', $site->twitter_title) }}"
                            placeholder="Twitter Title">
                    </div>
                    <div class="col-12 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-semibold mb-0">Twitter Description</label>

                        </div>
                        <textarea class="form-control" name="twitter_description" id="twitter_description" rows="2"
                            placeholder="Twitter Description">{{ old('twitter_description', $site->twitter_description) }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

