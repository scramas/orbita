<template>
  <section class="vesp-modal">
    <BModal ref="modal" v-model="showModal" v-bind="modalProps">
      <template #default>
        <BOverlay :opacity="0.5" :show="loading">
          <BForm ref="form" @submit.prevent="submit" @keydown="onKeydown">
            <slot name="form-fields" v-bind="{ record, loading, hide, submit }" />
            <input type="submit" class="d-none">
          </BForm>
        </BOverlay>
      </template>
      <template #footer>
        <slot name="footer" v-bind="{ record, loading, hide, submit, formSubmit }">
          <BButton :variant="props.cancelVariant" :disabled="loading" @click="hide">
            {{ $t(cancelTitle) }}
          </BButton>
          <BButton v-if="url" :variant="props.okVariant" :disabled="loading" @click.prevent="formSubmit">
            {{ $t(okTitle) }}
          </BButton>
        </slot>
      </template>
      <template v-for="slotName in Object.keys($slots)" #[slotName]="slotProps">
        <slot :name="slotName" v-bind="{ ...slotProps, record, loading, hide, submit, formSubmit }" />
      </template>
    </BModal>
  </section>
</template>

<script setup>
// Копия компонента VespModal из @vesp/frontend с исправлением:
// при закрытии модалки во время перехода на другую страницу (клик по логотипу,
// пункту меню и т.д.) модалка больше не перехватывает навигацию вызовом goBack().
import { computed, ref, onMounted, useAttrs } from "vue";
import { BModal } from "bootstrap-vue-next";
import { useNuxtApp, useRoute, navigateTo, useRouter, refreshNuxtData } from "#app";
const emit = defineEmits(["update:modelValue", "after-submit"]);
const { callHook } = useNuxtApp();
const modal = ref();
const form = ref();
const loading = ref(false);
const record = computed({
  get() {
    return props.modelValue;
  },
  set(newValue) {
    emit("update:modelValue", newValue);
  }
});
const props = defineProps({
  ...BModal.props,
  url: {
    type: String,
    default: ""
  },
  modelValue: {
    type: Object,
    default() {
      return {};
    }
  },
  method: {
    type: String,
    default: "POST"
  },
  updateKey: {
    type: String,
    default: ""
  },
  show: {
    type: Boolean,
    default: true
  },
  footerClass: {
    type: [Object, Array, String],
    default: "pt-2 justify-content-between"
  },
  okTitle: {
    type: String,
    default: "actions.submit"
  },
  cancelTitle: {
    type: String,
    default: "actions.cancel"
  },
  beforeSubmit: {
    type: Function,
    default(record2) {
      return record2;
    }
  }
});
const showModal = ref(false);
// Роут, на котором модалка была открыта
const openedRouteName = ref();
const attrs = useAttrs();
const modalProps = computed(() => {
  const values = { ...props, ...attrs };
  delete values.modelValue;
  delete values.show;
  delete values.url;
  delete values.method;
  delete values.beforeSubmit;
  if (!values.onHidden) {
    values.onHidden = goBack;
  }
  if (!values.onShown) {
    values.onShown = focusField;
  }
  return values;
});
const updateKey = props.updateKey || props.url?.split("/").join("-");
function formSubmit() {
  if (form.value && form.value.$el) {
    const submit2 = form.value.$el.querySelector('[type="submit"]');
    if (submit2) {
      submit2.click();
    } else {
      submit2();
    }
  } else {
    submit();
  }
}
async function submit() {
  if (!props.url) {
    return;
  }
  try {
    const values = await props.beforeSubmit(JSON.parse(JSON.stringify(record.value)));
    if (values) {
      if (typeof values === "string") {
        useToastError(values);
      } else {
        loading.value = true;
        const data = await useApi(props.url, { method: props.method.toUpperCase(), body: values });
        emit("after-submit", data);
        hide();
        await refreshNuxtData(updateKey);
      }
    }
  } catch (e) {
  } finally {
    loading.value = false;
  }
}
function hide() {
  modal.value.$emit("hide");
  showModal.value = false;
}
function goBack() {
  const router = useRouter();
  // Если пользователь уже перешёл на другую страницу (модалка закрывается
  // вместе со своей страницей) — никуда перенаправлять не нужно,
  // иначе этот переход отменяет навигацию пользователя и страница зависает
  if (openedRouteName.value && router.currentRoute.value.name !== openedRouteName.value) {
    return;
  }
  const route = useRoute();
  const idx = route.matched.findIndex((item) => item.name === route.name);
  if (idx > 0 && route.matched[idx - 1]) {
    navigateTo({ name: route.matched[idx - 1].name });
  } else {
    router.go(-1);
  }
  callHook("page:finish");
}
function focusField() {
  if (form.value && form.value.$el) {
    const input = form.value.$el.querySelector("input:not(:disabled)");
    if (input) {
      input.focus();
    }
  }
}
function onKeydown(e) {
  if ((e.metaKey || e.ctrlKey) && e.code === "KeyS") {
    e.preventDefault();
    formSubmit();
  }
}
onMounted(() => {
  openedRouteName.value = useRoute().name;
  if (props.show) {
    showModal.value = true;
  }
});
defineExpose({ hide, submit, formSubmit });
</script>
