import type { ExternalMediaItem } from '~/utils/externalMedia'
import { isNotFoundError } from '~/utils/httpError'

export const useExternalMediaItem = async (id: string) => {
  const base = useApiBase()
  const failed = useState(`external-media-item-failed-${id}`, () => false)

  const asyncData = await useAsyncData(
    `external-media-${id}`,
    async () => {
      try {
        const response = await laravelFetch<{ data: ExternalMediaItem }>(`${base}/external-media/${id}`)
        failed.value = false
        return response.data ?? null
      } catch (error) {
        if (isNotFoundError(error)) {
          throw createError({ statusCode: 404, statusMessage: 'Video not found', fatal: true })
        }
        failed.value = true
        return null
      }
    },
    {
      ...useLaravelFetchDefaults<ExternalMediaItem | null>(),
      server: true,
      default: (): ExternalMediaItem | null => null
    }
  )

  return {
    ...asyncData,
    failed
  }
}
