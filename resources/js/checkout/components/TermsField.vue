<script setup>
import { ref, computed } from 'vue';
import { form, fieldError, clearFieldError } from '../store';
import { t } from '../i18n';
import BaseModal from './BaseModal.vue';
import FieldError from './FieldError.vue';

const showTerms = ref(false);
const hasTermsError = computed(() => !!fieldError('accept_terms_privacy'));
</script>

<template>
    <div class="row mt-3">
        <div class="col-12">
            <div class="consent-box text-left" :class="{ 'has-error': hasTermsError }">
                <!-- Check 1: Obligatorio -->
                <label class="consent-item" for="check_terminos_privacidad">
                    <input
                        type="checkbox"
                        id="check_terminos_privacidad"
                        name="accept_terms_privacy"
                        value="1"
                        class="consent-checkbox"
                        :class="{ 'is-invalid': hasTermsError }"
                        v-model="form.consents.termsPrivacy"
                        required
                        @change="clearFieldError('accept_terms_privacy')"
                    >
                    <span class="consent-text">
                        {{ t('consentReadAndAccept') }}
                        <a
                            v-if="form.event.hasTerms"
                            href="#"
                            class="consent-link"
                            @click.prevent="showTerms = true"
                        >{{ t('consentTermsLink') }}</a>
                        <span v-else>{{ t('consentTermsLink') }}</span>
                        {{ t('consentAndThe') }}
                        <a
                            :href="form.urls.privacy"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="consent-link"
                        >{{ t('consentPrivacyLink') }}</a>
                        {{ t('consentPrivacySuffix') }}
                        <span class="consent-badge-req">{{ t('consentRequiredBadge') }}</span>
                        <FieldError name="accept_terms_privacy" />
                    </span>
                </label>

                <!-- Check 2: Opcional (Marketing propio Masso Eventos) -->
                <label class="consent-item" for="check_marketing_masso">
                    <input
                        type="checkbox"
                        id="check_marketing_masso"
                        name="accept_marketing_masso"
                        value="1"
                        class="consent-checkbox"
                        v-model="form.consents.marketingMasso"
                    >
                    <span class="consent-text">
                        {{ t('consentMarketingMasso') }}
                        <span class="consent-badge-opt">{{ t('consentOptionalBadge') }}</span>
                    </span>
                </label>

                <!-- Check 3: Opcional configurable por evento (Auspiciadores) -->
                <label
                    v-if="form.event.allowSponsorSharing"
                    class="consent-item"
                    for="check_marketing_auspiciadores"
                >
                    <input
                        type="checkbox"
                        id="check_marketing_auspiciadores"
                        name="accept_sponsor_sharing"
                        value="1"
                        class="consent-checkbox"
                        v-model="form.consents.sponsorSharing"
                    >
                    <span class="consent-text">
                        {{ t('consentSponsorSharing') }}
                        <span class="consent-badge-opt">{{ t('consentOptionalBadge') }}</span>
                    </span>
                </label>
            </div>
        </div>
    </div>

    <BaseModal id="englishModal" :show="showTerms" size="lg" @close="showTerms = false">
        <div class="modal-header">
            <h5 class="modal-title">{{ t('termsTitle') }}</h5>
            <button type="button" class="close" :aria-label="t('close')" @click="showTerms = false"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body" v-html="form.event.termsHtml"></div>
    </BaseModal>
</template>
